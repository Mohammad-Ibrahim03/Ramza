<section class="section panel" aria-label="Reported reviews">
    @forelse($reviewReports as $report)
        @php($review = $reportedReviews->get($report->entity_id))
        <article class="moderation-case">
            <div class="section-head"><h3>{{ $report->actor?->full_name ?? 'Review report' }}</h3><span class="pill">{{ $report->moderationDecision?->label() ?? 'Pending' }}</span></div>
            <p>@include('layouts.partials.local-time', ['value' => $report->created_at]) · {{ $review ? ($review->comment_hidden_at ? ($report->moderationDecision ? 'Comment hidden' : 'Hidden pending review') : 'Comment visible') : 'Review unavailable' }}</p>
            <p><strong>Report reason</strong> · {{ $report->details['reason'] ?? 'No reason recorded' }}</p>
            @if($report->details['comment'] ?? null)<blockquote class="message">{{ $report->details['comment'] }}</blockquote>@endif
            @if($review && $review->comment !== ($report->details['comment'] ?? null))
                <p><strong>Current comment</strong></p><blockquote class="message">{{ $review->comment ?: 'No comment' }}</blockquote>
            @endif
            @php($actions = \App\Models\ModerationDecision::REVIEW_ACTIONS)
            @php($available = $review ? ($report->moderationDecision ? ($review->comment_hidden_at ? ['restore_comment'] : ['hide_comment']) : ['hide_comment', 'dismissed']) : ['dismissed'])
            @include('marketplace.admin.moderation-decision', ['case' => $report, 'actions' => array_intersect_key($actions, array_flip($available)), 'privacy' => false])
        </article>
    @empty <p>No reviews have been reported.</p> @endforelse
    {{ $reviewReports->links() }}
</section>
