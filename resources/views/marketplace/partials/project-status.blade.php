<span class="project-status" data-state="{{ $project->status }}" title="{{ Str::headline($project->status) }}">
    <span class="project-status-dot" aria-hidden="true"></span>
    {{ \App\Models\Project::STATUS_LABELS[$project->status] ?? Str::headline($project->status) }}
</span>
