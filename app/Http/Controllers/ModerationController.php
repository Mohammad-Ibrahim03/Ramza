<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\ModerationDecision;
use App\Models\Review;
use App\Models\User;
use App\Services\AccountDeletion;
use App\Services\MarketplaceEvents;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;

class ModerationController extends Controller
{
    public function decide(Request $request, AuditLog $case, MarketplaceEvents $events, AccountDeletion $deletion)
    {
        $isReview = $case->action === 'review.reported';
        abort_unless($request->user()->role === ($isReview ? 'support' : 'admin'), 403);
        abort_unless($isReview || $case->action === 'privacy.deletion_requested', 404);
        $actions = $isReview ? ModerationDecision::REVIEW_ACTIONS : ModerationDecision::DELETION_ACTIONS;
        $data = $request->validate([
            'decision' => ['required', Rule::in(array_keys($actions))],
            'note' => [$isReview ? 'nullable' : 'required', 'string', 'max:1000'],
        ]);
        if ($data['decision'] === 'deleted') {
            $request->validate(['confirmation' => 'accepted']);

            return $this->deleteAccount($case, $request->user()->id, $data['note'], $deletion);
        }
        $moderator = $request->user()->id;
        DB::transaction(function () use ($case, $isReview, $data, $events, $moderator) {
            $case = AuditLog::lockForUpdate()->findOrFail($case->id);
            abort_if(!$isReview && !$case->actor_id, 409, 'This account has already been removed.');
            $existing = $case->moderationDecision;
            $action = $data['decision'];
            $note = $data['note'] ?? null;
            $visibilityChanged = false;

            $review = $isReview ? Review::lockForUpdate()->find($case->entity_id) : null;
            if ($isReview) {
                abort_if(AuditLog::where('action', 'review.reported')->where('entity_id', $case->entity_id)
                    ->where('id', '>', $case->id)->exists(), 409, 'Resolve the latest report instead.');
                abort_if(!$review && $action !== 'dismissed', 404);
            }
            if ($review) {
                $hiddenAt = $action === 'hide_comment' ? ($review->comment_hidden_at ?? now()) : null;
                $review->forceFill(['comment_hidden_at' => $hiddenAt]);
                $visibilityChanged = $review->isDirty('comment_hidden_at');
                if ($visibilityChanged) {
                    $review->save();
                }
            }
            if (!$visibilityChanged && $existing?->decision === $action && $existing->note === $note) {
                return;
            }
            $decision = $case->moderationDecision()->updateOrCreate([], [
                'moderator_id' => $moderator, 'decision' => $action, 'note' => $note, 'decided_at' => now(),
            ]);
            $events->record($moderator, 'moderation.decision_recorded', 'moderation_case', (string) $case->id, [
                'decision' => $action, 'note' => $note,
            ]);
            if ($case->actor_id) {
                $events->notify($case->actor_id, $isReview ? 'review.report_updated' : 'privacy.deletion_request_updated', [
                    'title' => $decision->label(),
                    ...($review ? ['project_id' => $review->project_id] : []),
                ]);
            }
        });

        return back()->with('status', 'Moderation decision saved.');
    }

    private function deleteAccount(AuditLog $case, string $moderator, string $note, AccountDeletion $deletion)
    {
        [$email, $files] = DB::transaction(function () use ($case, $moderator, $note, $deletion) {
            $account = User::lockForUpdate()->find($case->actor_id);
            abort_unless($account, 409, 'This account has already been removed.');
            $case = AuditLog::lockForUpdate()->findOrFail($case->id);
            abort_unless($case->actor_id === $account->id && $case->entity_id === $account->id, 409);
            $files = $deletion->delete($account);
            $case->moderationDecision()->updateOrCreate([], [
                'moderator_id' => $moderator, 'decision' => 'deleted', 'note' => $note, 'decided_at' => now(),
            ]);

            return [$account->email, $files];
        });
        $deletion->removeFiles($files);

        $mailer = config('mail.default');
        if (config("mail.mailers.{$mailer}.transport") === 'log') {
            return back()->with('status', 'Account permanently deleted. Confirmation email was skipped because outbound mail is not configured.');
        }

        try {
            Mail::raw("Your Ramza account has been permanently deleted.\n\n".$note, function ($message) use ($email) {
                $message->to($email)->subject('Ramza account deletion completed');
            });
        } catch (\Exception $error) {
            report($error);

            return back()->withErrors(['deletion' => 'Account deleted, but the confirmation email could not be sent.']);
        }

        return back()->with('status', 'Account permanently deleted. Confirmation email sent.');
    }
}
