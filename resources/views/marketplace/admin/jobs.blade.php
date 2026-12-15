<section class="panel">
    <div class="section-head"><h2>Job openings</h2><span class="pill" data-filter-total data-result-label="job">{{ $jobs->total() }} {{ Str::plural('job', $jobs->total()) }}</span></div>
    <form class="record-filters" method="GET" action="{{ route('admin.jobs.index') }}">
        <label class="record-filter-search">Search jobs<input class="form-control" type="search" name="job_search" value="{{ $search }}" placeholder="Job title, company or employer" maxlength="150"></label>
        @include('marketplace.partials.filter-select', ['label'=>'Visibility','field'=>'visibility','default'=>'open','options'=>['open'=>'Open','removed'=>'Removed','all'=>'All jobs']])
        @include('marketplace.partials.filter-select', ['label'=>'Applicants','field'=>'applicants','options'=>[''=>'All','with'=>'With applicants','without'=>'No applicants']])
        <noscript><button class="btn btn-primary">Search</button></noscript>
    </form>
    @include('marketplace.admin.job-results')
</section>
