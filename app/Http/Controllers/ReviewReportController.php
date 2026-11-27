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
        DB::transaction(function () use ($events, $review, $actor, $reason) {
            $review = Review::lockForUpdate()->findOrFail($review->id);
            $project = Project::findOrFail($review->project_id);
            abort_unless(
                in_array($actor, [$project->client_id, $project->freelancer_id], true) && $review->reviewer_id !== $actor,
                403
            );
            if (!AuditLog::where('actor_id', $actor)->where('action', 'review.reported')->where('entity_id', $review->id)->exists()) {
                $events->record($actor, 'review.reported', 'review', $review->id, [
                    'reason' => $reason, 'comment' => $review->comment, 'rating' => $review->rating,
                ]);
            }
        });

        return back()->with('status', 'Review reported for moderation.');
    }
}
