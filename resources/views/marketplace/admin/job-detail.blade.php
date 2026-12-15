<a class="page-back text-link" href="{{ route('admin.jobs.index',request()->only(['job_search','visibility','applicants','page'])) }}">&larr; Back to jobs</a>
<section class="panel">
    <div class="section-head"><h2>{{ $job->title }}</h2><span class="pill">{{ $job->trashed() ? 'Removed' : 'Open' }}</span></div>
    @if($job->company?->company_name)<p>{{ $job->company->company_name }}</p>@endif
    <p>Posted by {{ $job->employer?->full_name }} &middot; @include('layouts.partials.local-time',['value'=>$job->created_at])</p>
    @if($job->trashed())<p>Removed @include('layouts.partials.local-time',['value'=>$job->deleted_at])</p>@endif
    <p class="message">{{ $job->description }}</p>
</section>
<section class="panel mt-4">
    <div class="section-head"><h2>Applicants</h2><span class="pill">{{ $applicants->total() }}</span></div>
    @php \App\Support\ProfileUrl::preload($applicants->pluck('freelancer_id')); @endphp
    @forelse($applicants as $entry)
        <article class="admin-surface mb-3">
            <div class="section-head">
                <h3><a class="text-link" href="{{ \App\Support\ProfileUrl::to($entry->freelancer_id) }}">{{ $entry->freelancer?->full_name }}</a></h3>
                <small>Applied @include('layouts.partials.local-time',['value'=>$entry->created_at])</small>
            </div>
            <p class="message">{{ $entry->cover_letter }}</p>
        </article>
    @empty
        <p>No applications yet.</p>
    @endforelse
    {{ $applicants->links() }}
</section>
