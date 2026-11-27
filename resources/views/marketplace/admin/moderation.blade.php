<p class="admin-description">Review flagged comments and account deletion requests. Comment decisions keep the star rating. Account decisions update the request status and notify the account owner.</p>
<section class="section panel"><h2>Data deletion requests</h2>
    @forelse($deletionRequests as $entry)
        <article class="moderation-case">
            <div class="section-head"><h3>{{ $entry->actor?->full_name ?? 'Account request' }}</h3><span class="pill">{{ $entry->actor ? ($entry->moderationDecision?->label() ?? 'Pending') : 'Account removed' }}</span></div>
            <p>{{ $entry->actor?->email ?? $entry->entity_id }} · @include('layouts.partials.local-time', ['value' => $entry->created_at])</p>
            @if($entry->actor)
                @include('marketplace.admin.moderation-decision', ['case' => $entry, 'actions' => \App\Models\ModerationDecision::DELETION_ACTIONS, 'privacy' => true])
            @else
                <p>The account has been removed.</p>
            @endif
        </article>
    @empty <p>No account deletion requests.</p> @endforelse
    {{ $deletionRequests->links() }}
</section>
<section class="section panel"><h2>Reported reviews</h2>
    @forelse($reviewReports as $report)
        @php($review = $reportedReviews->get($report->entity_id))
        <article class="moderation-case">
            <div class="section-head"><h3>{{ $report->actor?->full_name ?? 'Review report' }}</h3><span class="pill">{{ $report->moderationDecision?->label() ?? 'Pending' }}</span></div>
            <p>@include('layouts.partials.local-time', ['value' => $report->created_at]) · {{ $review ? ($review->comment_hidden_at ? 'Comment hidden' : 'Comment visible') : 'Review unavailable' }}</p>
            <p><strong>Report reason</strong> · {{ $report->details['reason'] ?? 'No reason recorded' }}</p>
            @if($report->details['comment'] ?? null)<blockquote class="message">{{ $report->details['comment'] }}</blockquote>@endif
            @if($review && $review->comment !== ($report->details['comment'] ?? null))
                <p><strong>Current comment</strong></p><blockquote class="message">{{ $review->comment ?: 'No comment' }}</blockquote>
            @endif
            @php($actions = \App\Models\ModerationDecision::REVIEW_ACTIONS)
            @php($available = $review ? ($review->comment_hidden_at ? ['restore_comment', 'dismissed'] : ['hide_comment', 'dismissed']) : ['dismissed'])
            @include('marketplace.admin.moderation-decision', ['case' => $report, 'actions' => array_intersect_key($actions, array_flip($available)), 'privacy' => false])
        </article>
    @empty <p>No reviews have been reported.</p> @endforelse
    {{ $reviewReports->links() }}
</section>
