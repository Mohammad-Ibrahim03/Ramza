<section class="client-overview" aria-label="Project statistics">
    @foreach([
        ['Total projects', $counts->sum(), 'workspace', 'total'],
        ['Active', $counts->except(['completed','cancelled','disputed'])->sum(), 'calendar', 'active'],
        ['Completed', $counts->get('completed', 0), 'checklist', 'completed'],
        ['Disputed', $counts->get('disputed', 0), 'shield', 'disputed'],
    ] as [$label, $count, $icon, $tone])
        <article class="client-metric" data-tone="{{ $tone }}">
            <span class="client-metric-icon">@include('layouts.partials.icon', ['icon' => $icon])</span>
            <div>
                <h2>{{ $label }}</h2>
                <strong data-count-up="{{ $count }}">{{ $count }}</strong>
            </div>
        </article>
    @endforeach
</section>
@include('marketplace.partials.workspace-project-list')
