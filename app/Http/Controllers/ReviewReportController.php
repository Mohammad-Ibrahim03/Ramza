<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Project;
use App\Models\Review;
use App\Services\MarketplaceEvents;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReviewReportController extends Controller
{
    public function store(Request $request, Review $review, MarketplaceEvents $events)
    {
        $reason = $request->validate(['reason' => 'required|string|min:5|max:1000'])['reason'];
        $actor = $request->user()->id;
        $status = DB::transaction(function () use ($events, $review, $actor, $reason) {
            $review = Review::lockForUpdate()->findOrFail($review->id);
            $project = Project::findOrFail($review->project_id);
            abort_unless(
                in_array($actor, [$project->client_id, $project->freelancer_id], true) && $review->reviewer_id !== $actor,
                403
            );
            abort_if(blank($review->comment), 422, 'There is no comment to report.');
            $latest = AuditLog::where('action', 'review.reported')->where('entity_id', $review->id)
                ->latest('id')->first();
            if ($latest?->moderationDecision && ($latest->details['comment'] ?? null) === $review->comment) {
                return 'This comment has already been reviewed.';
            }
            if (!$review->comment_hidden_at) {
                $review->update(['comment_hidden_at' => now()]);
            }
            if (!$latest || $latest->moderationDecision) {
                $events->notifySupport('review.reported', ['title'=>'A reported comment needs review']);
                $events->record($actor, 'review.reported', 'review', $review->id, [
                    'reason' => $reason, 'comment' => $review->comment, 'rating' => $review->rating,
                ]);
            }

            return 'Comment hidden pending review.';
        });

        return back()->with('status', $status);
    }
}
