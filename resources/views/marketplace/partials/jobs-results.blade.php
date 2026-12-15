    <div data-filter-output style="display:contents" data-result-count="{{ $jobs->total() }}">
    <div class="job-edition">
        @forelse($jobs as $job)
            <article class="job-listing" data-local-search="{{ $job->title }} {{ $job->company?->company_name ?? $job->employer?->full_name }}">
                @include('marketplace.partials.job-company')
                <h2><a href="{{ route('jobs.show', $job) }}">{{ $job->title }}</a></h2>
                <p>{{ Str::limit($job->description, 185) }}</p>
                @if($job->client_id === auth()->id())
                    <a class="paper-link" href="{{ route('jobs.show', $job) }}#job-applicants">{{ $job->applications_count }} {{ Str::plural('applicant', $job->applications_count) }} &rarr;</a>
                @elseif($job->has_applied)
                    <span class="paper-badge">Applied</span>
                @else
                    <a class="paper-link" href="{{ route('jobs.show', $job) }}">Read listing &rarr;</a>
                @endif
            </article>
        @empty
            <p>No matching openings.</p>
        @endforelse
    </div>
    {{ $jobs->links() }}
    </div>
