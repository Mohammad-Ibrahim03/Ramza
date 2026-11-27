<div class="tile-grid metric-grid">
    @foreach([
        'Total projects' => $counts->sum(),
        'Active' => $counts->except(['completed','cancelled','disputed'])->sum(),
        'Completed' => $counts->get('completed', 0),
        'Disputed' => $counts->get('disputed', 0),
    ] as $label => $count)
        <article class="panel metric-card"><h2>{{ $label }}</h2><strong data-count-up="{{ $count }}">{{ $count }}</strong></article>
    @endforeach
</div>
@include('marketplace.partials.workspace-project-list')
