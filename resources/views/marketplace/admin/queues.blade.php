<section @class(['section', 'tile-grid' => $section === 'queues', 'admin-records' => $section !== 'queues'])>
    @if(in_array($section, ['queues', 'applications'], true))
    <article class="panel"><h2>Application queue</h2>
        @if($section === 'applications')
        <form class="record-filters" method="GET" action="{{ route(auth()->user()->role === 'support' ? 'admin.operations' : 'admin.section', 'applications') }}">
            @include('marketplace.partials.filter-select', ['label' => 'Status', 'field' => 'application_status', 'default' => 'all', 'options' => ['all' => 'All statuses', 'pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected']])
            @include('marketplace.partials.filter-select', ['label' => 'Type', 'field' => 'application_kind', 'options' => ['' => 'All types', 'student' => 'Student', 'graduate' => 'Graduate']])
            <noscript><button class="btn btn-primary">Apply filters</button></noscript>

        </form>
        @endif
        <div class="table-responsive"><table class="table">
            <thead><tr><th scope="col">Applicant</th><th scope="col">Type</th><th scope="col">Status</th><th scope="col">Submitted</th><th scope="col">Review deadline</th><th scope="col">Action</th></tr></thead>
            <tbody>@forelse($applications as $application)
                <tr><td>{{ $application->applicant_name }}</td><td>{{ Str::headline($application->kind) }}</td><td><span class="pill">{{ Str::headline($application->status) }}</span></td>
                    <td>@include('layouts.partials.local-time', ['value' => $application->submitted_at])</td>
                    <td>@include('layouts.partials.local-time', ['value' => $application->due_at])</td>
                    <td><a class="text-link" href="{{ route('admin.applications.review', $application) }}">Review</a></td></tr>
            @empty <tr><td colspan="6">No matching applications.</td></tr> @endforelse</tbody>
        </table></div>
        {{ $applications->withQueryString()->links() }}
    </article>
    @endif
    @if(in_array($section, ['queues', 'disputes'], true))
    <article class="panel"><h2>Dispute</h2>
        @if($section === 'disputes')
        <form class="record-filters" method="GET" action="{{ route(auth()->user()->role === 'support' ? 'admin.operations' : 'admin.section', 'disputes') }}">
            @include('marketplace.partials.filter-select', ['label' => 'Status', 'field' => 'dispute_status', 'options' => ['' => 'Unresolved', 'open' => 'Open', 'in_review' => 'In review', 'resolved' => 'Resolved', 'all' => 'All statuses']])
            <noscript><button class="btn btn-primary">Apply filters</button></noscript>

        </form>
        @endif
        <div class="table-responsive"><table class="table">
            <thead><tr><th scope="col">Project</th><th scope="col">Status</th><th scope="col">Resolution deadline</th><th scope="col">Action</th></tr></thead>
            <tbody>@forelse($tickets as $ticket)
                <tr><td>{{ $ticket->project?->proposal?->displayTitle() ?? 'Dispute ticket' }}</td>
                    <td><span class="pill">{{ Str::headline($ticket->status) }}</span></td>
                    <td>@include('layouts.partials.local-time', ['value' => $ticket->resolve_by])</td>
                    <td><a class="text-link" href="{{ route('admin.support.show', $ticket) }}">Open ticket</a></td></tr>
            @empty <tr><td colspan="4">No matching disputes.</td></tr> @endforelse</tbody>
        </table></div>
        {{ $tickets->withQueryString()->links() }}
    </article>
    @endif
    @if(in_array($section, ['queues', 'projects'], true))
    <article class="panel" data-record-layout="admin-projects"><div class="section-head"><h2>All projects</h2><span data-filter-total class="pill">{{ $projects->total() }} {{ Str::plural('project', $projects->total()) }}</span></div>
    @if($section === 'projects')
        <form class="record-filters" method="GET" action="{{ route(auth()->user()->role === 'support' ? 'admin.operations' : 'admin.section', 'projects') }}">
            <label class="record-filter-search">Search projects<input class="form-control" type="search" name="project_search" value="{{ $projectSearch }}" placeholder="Project title, reference or participant" maxlength="150"></label>
            @include('marketplace.partials.filter-select', ['label' => 'Status', 'field' => 'project_status', 'options' => ['' => 'All statuses'] + $projectStates])
            <noscript><button class="btn btn-primary">Apply filters</button></noscript>

        </form>
    @endif
    @include('marketplace.partials.projects-results')</article>
    @endif
</section>
