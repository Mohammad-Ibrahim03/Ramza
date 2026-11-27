<section class="section">
    <div class="section-head"><h2>Your projects</h2>
        <form method="GET" class="workspace-filter"><label for="project-status">Status</label><select class="form-select" id="project-status" name="status">
            <option value="">All projects</option>
            @foreach($counts as $status => $total)<option value="{{ $status }}" @selected($status === $filter)>{{ \App\Models\Project::STATUS_LABELS[$status] ?? Str::headline($status) }} ({{ $total }})</option>@endforeach
        </select><noscript><button class="btn btn-outline-primary">Filter</button></noscript></form>
    </div>
    <div class="workspace-projects">
        @forelse($projects as $project)
            <article class="panel workspace-project">
                @include('marketplace.partials.project-status')
                @if($project->client_completed_at && $project->status === 'released')<span class="pill">Marked complete by client</span>@endif
                <h3><a href="{{ route('projects.show', $project) }}">{{ $project->proposal?->displayTitle() ?? 'Untitled project' }}</a></h3>
                <p>Due @include('layouts.partials.local-time', ['value' => $project->deadline_at, 'fallback' => 'Not set'])</p>
                @include('marketplace.partials.project-stages')
                <div class="actions">
                    <a class="btn btn-primary" href="{{ route('projects.show', $project) }}">Open project</a>
                    @if($project->proposal)<a class="text-link" href="{{ route('proposals.show', $project->proposal) }}">Invoice</a>
                    <a class="text-link" href="{{ route('conversations.show', $project->proposal->conversation_id) }}">Chat</a>@endif
                </div>
            </article>
        @empty
            <p class="panel empty-state">No projects in this view yet.</p>
        @endforelse
    </div>
    <div class="mt-3">{{ $projects->links() }}</div>
</section>
