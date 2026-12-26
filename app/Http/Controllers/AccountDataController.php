<?php

namespace App\Http\Controllers;

use App\Models\Application;
use App\Models\AuditLog;
use App\Models\Brief;
use App\Models\ClientProfile;
use App\Models\FreelancerProfile;
use App\Models\JobApplication;
use App\Models\Message;
use App\Models\PortfolioItem;
use App\Models\Review;
use App\Models\Subscription;
use App\Models\User;
use App\Services\MarketplaceEvents;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AccountDataController extends Controller
{
    public function show(Request $request)
    {
        $latest = AuditLog::with('moderationDecision')->where('actor_id', $request->user()->id)->where('action', 'privacy.deletion_requested')->latest('id')->first();

        return view('marketplace.account-data', compact('latest'));
    }

    public function download(Request $request)
    {
        $user = $request->user();
        $id = $user->id;
        $data = [
            'account' => $user->only(['id', 'email', 'full_name', 'role', 'country', 'locale', 'timezone', 'created_at']),
            'company' => ClientProfile::find($id),
            'member_profile' => $user->role === 'client' ? $user->only(['member_slug','member_details','member_views']) : null,
            'freelancer' => FreelancerProfile::find($id)?->makeHidden(['cv_url', 'search_embedding']),
            'applications' => Application::where('applicant_email', $user->email)
                ->get(['id', 'kind', 'portfolio_url', 'status', 'submitted_at', 'due_at', 'decided_at', 'barred_until', 'reject_reason']),
            'portfolio' => PortfolioItem::where('freelancer_id', $id)->get()->makeHidden('storage_path'),
            'briefs' => Brief::where('client_id', $id)->get(['id', 'description', 'deadline_days', 'ai_extracted', 'created_at']),
            'messages' => Message::where('sender_id', $id)->get(['id', 'body', 'created_at']),
            'reviews' => Review::where('reviewer_id', $id)->get(['rating', 'comment', 'created_at', ...array_keys(Review::CRITERIA)]),
            'subscriptions' => Subscription::where('user_id', $id)->get(['plan_id', 'status', 'current_period_end', 'created_at']),
            'job_applications' => JobApplication::where('freelancer_id', $id)->get(['cover_letter', 'created_at']),
        ];

        return response()->json($data, headers: [
            'Content-Disposition' => 'attachment; filename="ramza-account-data.json"',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function requestDeletion(Request $request, MarketplaceEvents $events)
    {
        $request->validate(['confirmation' => 'accepted']);
        $id = $request->user()->id;
        DB::transaction(function () use ($id, $events) {
            User::lockForUpdate()->findOrFail($id);
            if (AuditLog::where('actor_id', $id)->where('action', 'privacy.deletion_requested')
                ->where('created_at', '>=', now()->subDay())->exists()) {
                return;
            }
            $events->record($id, 'privacy.deletion_requested', 'user', $id);
            foreach (User::where('role', 'admin')->where('is_active', true)->pluck('id') as $admin) {
                $events->notify($admin, 'privacy.deletion_requested', ['user_id' => $id]);
            }
        });

        return back()->with('status', 'Your data deletion request was sent to the administrator.');
    }
}
