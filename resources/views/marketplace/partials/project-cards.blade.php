@php($projectRoute = $projectAudience === 'admin' ? 'admin.projects.show' : 'projects.show')
    <div class="workspace-projects">
        @forelse($projects as $project)
            <article class="panel workspace-project" @if($projectAudience === 'admin') data-local-search="{{ $project->proposal?->displayTitle() }} {{ $project->client?->full_name }} {{ $project->freelancer?->full_name }} {{ $project->id }}" @endif data-state="{{ $project->status }}">
                <div class="workspace-project-top">
                    <span class="workspace-project-icon">@include('layouts.partials.icon', ['icon' => 'workspace'])</span>
                    @include('marketplace.partials.project-status')
                </div>
                <h3><a href="{{ route($projectRoute, $project) }}">{{ $project->proposal?->displayTitle() ?? 'Untitled project' }}</a></h3>
                @if($projectAudience === 'admin')
                    <p>{{ $project->client?->full_name }} &middot; {{ $project->freelancer?->full_name }}</p>
                @elseif($projectAudience === 'freelancer')
                    <p>{{ $project->client?->full_name }}</p>
                @endif
                <p class="workspace-project-due">
                    @include('layouts.partials.icon', ['icon' => 'calendar'])
                    Due @include('layouts.partials.local-time', ['value' => $project->deadline_at, 'fallback' => 'Not set'])
                </p>
                @if($project->client_completed_at && $project->status === 'released')
                    <p class="workspace-project-note">@include('layouts.partials.icon', ['icon' => 'checklist']) Marked complete by client</p>
                @endif
                <div class="workspace-project-milestones">
                    @include('marketplace.partials.project-stages')
                </div>
                <div class="workspace-project-actions">
                    <a class="btn btn-primary" href="{{ route($projectRoute, $project) }}">Open project @include('layouts.partials.icon', ['icon' => 'open'])</a>
                    @if($project->proposal && $projectAudience !== 'admin')
                        @if($projectAudience === 'freelancer' && $project->deadline_at)
                            <a class="workspace-project-link" href="{{ route('calendar.index', ['month' => $project->deadline_at->copy()->setTimezone(\App\Support\LocalTime::zone(request()))->format('Y-m'), 'project' => $project->id]) }}#project-checklist">@include('layouts.partials.icon', ['icon' => 'checklist']) Checklist</a>
                        @endif
                        <a class="workspace-project-link" href="{{ route('proposals.show', $project->proposal) }}">@include('layouts.partials.icon', ['icon' => 'billing']) Invoice</a>
                        <a class="workspace-project-link" href="{{ route('conversations.show', $project->proposal->conversation_id) }}">@include('layouts.partials.icon', ['icon' => 'message']) Chat</a>
                    @endif
                </div>
            </article>
        @empty
            <p class="panel empty-state">No projects in this view yet.</p>
        @endforelse
    </div>
