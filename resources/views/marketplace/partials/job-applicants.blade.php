<section id="job-applicants" class="hiring-list">
    <div class="hiring-row">
        <h2>Applicants <span>{{ $applications->total() }}</span></h2>
        @if($applications->total() > 1)<small>Newest first</small>@endif
    </div>
    @php \App\Support\ProfileUrl::preload($applications->pluck('freelancer_id')); @endphp
    @forelse($applications as $application)
        <article class="opening-card hiring-person">
            @include('marketplace.partials.user-avatar', ['person' => $application->freelancer])
            <div class="hiring-row">
                <h3><a href="{{ \App\Support\ProfileUrl::to($application->freelancer_id) }}">{{ $application->freelancer->full_name }}</a></h3>
                @include('layouts.partials.local-time', ['value' => $application->created_at])
            </div>
            <p dir="auto">{{ $application->cover_letter }}</p>
            <div class="actions">
                <a class="btn btn-outline-primary" href="{{ \App\Support\ProfileUrl::to([$application->freelancer_id, 'section' => 'portfolio']) }}">View portfolio</a>
                @if($application->cv_path)
                    <a class="btn btn-outline-primary" href="{{ URL::temporarySignedRoute('jobs.download', now()->addMinutes(30), [$job, $application]) }}">Download CV</a>
                @endif
            </div>
        </article>
    @empty
        <p>No applications yet.</p>
    @endforelse
    {{ $applications->fragment('job-applicants')->links() }}
</section>
