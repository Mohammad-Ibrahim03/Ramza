<button class="btn btn-outline-primary mt-3" type="button" data-open-dialog="reports-{{ $person->id }}"
    @disabled(!$stats->reports->total())>View reports ({{ $stats->reports->total() }})</button>
<dialog class="operation-dialog" id="reports-{{ $person->id }}" aria-labelledby="reports-heading-{{ $person->id }}"
    @if(request()->has('reports_'.$person->id)) data-auto-dialog @endif>
    <form method="dialog" class="dialog-close"><button class="btn btn-outline-primary" aria-label="Close">&times;</button></form>
    <h2 id="reports-heading-{{ $person->id }}">Comment reports · {{ $person->full_name }}</h2>
    <p>Both directions · {{ $stats->upheld }} upheld · {{ $stats->dismissed }} dismissed · {{ $stats->restored }} restored · {{ $stats->pending }} pending</p>
    @foreach($stats->reports as $report)
        <article class="admin-surface p-3 mb-3">
            <div class="d-flex flex-wrap justify-content-between gap-2">
                <strong>{{ $report->actor_id === $person->id ? 'Filed by this person' : 'About their comment' }}</strong>
                <span class="pill">{{ $report->moderationDecision?->label() ?? 'Pending' }}</span>
            </div>
            <p>Written by {{ $report->author_name ?? 'Unavailable' }} · Reported by {{ $report->actor?->full_name ?? 'Unavailable' }}</p>
            <blockquote class="message text-break">{{ $report->details['comment'] ?? 'Original text unavailable' }}</blockquote>
            <p class="text-break">Reason · {{ $report->details['reason'] ?? 'Unavailable' }}</p>
            @include('layouts.partials.local-time', ['value' => $report->created_at])
            @if($report->project_id)<a class="text-link" href="{{ route('admin.projects.show', $report->project_id) }}">Open project &nearr;</a>@endif
        </article>
    @endforeach
    {{ $stats->reports->appends(request()->except(['reports_'.$project->client_id, 'reports_'.$project->freelancer_id]))->links() }}
</dialog>
