<section class="section client-project-section" data-record-layout="client-projects" data-record-default="cards">
    <div class="section-head"><h2>Your projects</h2>
        <form method="GET" class="workspace-filter"><label for="project-status">Status</label><select class="form-select" id="project-status" name="status">
            <option value="">All projects</option>
            @foreach($counts as $status => $total)<option value="{{ $status }}" @selected($status === $filter)>{{ \App\Models\Project::STATUS_LABELS[$status] ?? Str::headline($status) }} ({{ $total }})</option>@endforeach
        </select><noscript><button class="btn btn-outline-primary">Filter</button></noscript></form>
    </div>
    @include('marketplace.partials.record-layout')
    <div data-record-view="cards">
        @include('marketplace.partials.project-cards', ['projectAudience' => 'client'])
    </div>
    <div class="table-responsive" data-record-view="table" hidden>
        <table class="table align-middle">
            <thead><tr><th scope="col">Project</th><th scope="col">Status</th><th scope="col">Deadline</th><th scope="col">Actions</th></tr></thead>
            <tbody>
                @forelse($projects as $project)
                    <tr>
                        <td>{{ $project->proposal?->displayTitle() ?? 'Untitled project' }}</td>
                        <td>@include('marketplace.partials.project-status')</td>
                        <td>@include('layouts.partials.local-time', ['value' => $project->deadline_at, 'fallback' => 'Not set'])</td>
                        <td><div class="actions">
                            <a class="text-link" href="{{ route('projects.show', $project) }}">Open project</a>
                            @if($project->proposal)
                                <a class="text-link" href="{{ route('proposals.show', $project->proposal) }}">Invoice</a>
                                <a class="text-link" href="{{ route('conversations.show', $project->proposal->conversation_id) }}">Chat</a>
                            @endif
                        </div></td>
                    </tr>
                @empty
                    <tr><td colspan="4">No projects in this view yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $projects->links() }}</div>
</section>
