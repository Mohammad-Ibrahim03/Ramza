<a class="text-link page-back" href="{{ route('admin.users.index') }}">&larr; All users</a>
<section class="panel">
    <div class="section-head"><h2>{{ $user->full_name }}</h2>
        @if($user->role !== 'admin' || auth()->id() === $user->id)
            <a class="btn btn-outline-primary" href="{{ route('admin.users.edit', $user) }}">Edit account</a>
        @endif
    </div>
    <p>{{ $user->email }} · {{ ucfirst($user->role) }} · {{ $user->country }}</p>
    @if($user->freelancerProfile)
        <p>{{ $user->freelancerProfile->headline }} · {{ $user->freelancerProfile->city }}</p>
        <a class="text-link" href="{{ \App\Support\ProfileUrl::to($user->id) }}">Freelancer profile</a>
    @endif
    @if($user->role !== 'admin')
        @include('marketplace.partials.delete-entry', ['dialogId' => 'delete-admin-user', 'entryLabel' => 'account',
            'deleteUrl' => route('admin.users.destroy', $user)])
    @endif
</section>
<section class="panel mt-3"><h2>Related projects</h2>
    <ul class="workspace-list">
        @forelse($projects as $project)
            <li><a href="{{ route('admin.projects.show', $project) }}">{{ $project->proposal->displayTitle() }}</a>
                <span>{{ \App\Models\Project::STATUS_LABELS[$project->status] }}</span></li>
        @empty
            <li>No projects for this account.</li>
        @endforelse
    </ul>
    {{ $projects->links() }}
</section>
