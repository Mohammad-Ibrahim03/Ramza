<p class="text-muted">{{ $counts->sum() }} {{ Str::plural('project', $counts->sum()) }} across your workspace.</p>
@include('marketplace.partials.freelancer-page-stats')
<section class="panel section" data-record-layout="freelancer-projects">
    <div class="section-head">
        <h2>Your projects</h2>
        <form method="GET" action="{{ route('workspace.projects') }}" class="workspace-filter">
            <label for="project-status">Status</label>
            <select class="form-select" id="project-status" name="status">
                <option value="">All projects</option>
                @foreach($counts as $status => $total)
                    <option value="{{ $status }}" @selected($status === $filter)>{{ \App\Models\Project::STATUS_LABELS[$status] ?? Str::headline($status) }} ({{ $total }})</option>
                @endforeach
            </select>
            <noscript><button class="btn btn-outline-primary">Filter</button></noscript>
        </form>
    </div>
    @include('marketplace.partials.record-layout')
    <div class="table-responsive" data-record-view="table">
        <table class="table align-middle studio-project-table">
            <thead><tr><th scope="col">Project</th><th scope="col">Status</th><th scope="col">Deadline</th><th scope="col">Actions</th></tr></thead>
            <tbody>
                @forelse($projects as $project)
                    <tr>
                        <td><a class="text-link" href="{{ route('projects.show', $project) }}">{{ $project->proposal->displayTitle() }}</a><small>{{ $project->client?->full_name }}</small></td>
                        <td>@include('marketplace.partials.project-status')</td>
                        <td>@include('layouts.partials.local-time', ['value' => $project->deadline_at, 'fallback' => 'Not set'])</td>
                        <td><nav class="studio-project-actions" aria-label="Project actions">
                            @foreach([
                                ['Open project', 'open', route('projects.show', $project)],
                                ['Checklist', 'checklist', route('calendar.index', ['month' => $project->deadline_at->copy()->setTimezone(\App\Support\LocalTime::zone(request()))->format('Y-m'), 'project' => $project->id]).'#project-checklist'],
                                ['Agreement', 'catalog', route('proposals.show', $project->proposal)],
                                ['Chat', 'message', route('conversations.show', $project->proposal->conversation_id)],
                            ] as [$label, $icon, $url])
                                <a class="studio-action-icon" href="{{ $url }}" aria-label="{{ $label }}" title="{{ $label }}">@include('layouts.partials.icon', ['icon' => $icon])</a>
                            @endforeach
                        </nav></td>
                    </tr>
                @empty
                    <tr><td colspan="4">No projects match this view.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="client-project-section" data-record-view="cards" hidden>@include('marketplace.partials.project-cards', ['projectAudience' => 'freelancer'])</div>
    {{ $projects->links() }}
</section>
