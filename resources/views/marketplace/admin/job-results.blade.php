    <div data-filter-output data-result-count="{{ $jobs->total() }}">
        <div class="table-responsive">
            <table class="table align-middle admin-job-list">
                <thead><tr><th>Job title</th><th>Employer</th><th>Posted</th><th>Applicants</th><th>Status</th><th>Details</th></tr></thead>
                <tbody>
                @forelse($jobs as $job)
                    @php($url = route('admin.jobs.show', ['job'=>$job]+request()->only(['job_search','visibility','applicants','page'])))
                    <tr>
                        <td><a class="text-link admin-job-title" href="{{ $url }}">{{ $job->title }}</a></td>
                        <td>{{ $job->company?->company_name ?: $job->employer?->full_name }}</td>
                        <td>@include('layouts.partials.local-time',['value'=>$job->created_at,'format'=>'date'])</td>
                        <td>{{ $job->applications_count }}</td>
                        <td><span class="pill">{{ $job->trashed() ? 'Removed' : 'Open' }}</span></td>
                        <td><a class="btn btn-outline-primary" href="{{ $url }}">View job</a></td>
                    </tr>
                @empty
                    <tr><td colspan="6">No jobs match these filters.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        {{ $jobs->links() }}
    </div>
