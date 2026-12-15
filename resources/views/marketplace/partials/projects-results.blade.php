    <div data-filter-output style="display:contents" data-result-count="{{ $projects->total() }}">
    @include('marketplace.partials.record-layout')
    <div class="table-responsive" data-record-view="table"><table class="table">
        <thead><tr><th scope="col">Project</th><th scope="col">Client</th><th scope="col">Freelancer</th><th class="project-status-cell" scope="col">Status</th><th scope="col">Deadline</th></tr></thead>
        <tbody>@forelse($projects as $project)<tr data-local-search="{{ $project->proposal?->displayTitle() }} {{ $project->client?->full_name }} {{ $project->freelancer?->full_name }} {{ $project->id }}">
            <td><a class="text-link" href="{{ route('admin.projects.show', $project) }}">{{ $project->proposal?->displayTitle() ?? 'Untitled project' }}</a></td>
            <td>{{ $project->client?->full_name }}</td><td>{{ $project->freelancer?->full_name }}</td>
            <td class="project-status-cell">@include('marketplace.partials.project-status')</td><td>@include('layouts.partials.local-time', ['value' => $project->deadline_at, 'format' => 'date'])</td>
        </tr>@empty <tr><td colspan="5">No matching projects.</td></tr>@endforelse</tbody>
    </table></div>
    <div class="client-project-section" data-record-view="cards" hidden>@include('marketplace.partials.project-cards', ['projectAudience' => 'admin'])</div>
    {{ $projects->withQueryString()->links() }}
    </div>
