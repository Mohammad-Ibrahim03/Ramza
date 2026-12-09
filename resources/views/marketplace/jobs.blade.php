@extends('layouts.app')

@section('title', 'Job board')
@section('main-class', 'container page-content operation-page')

@section('content')
<div class="job-paper">
    <header class="job-masthead"><p class="eyebrow">RAMZA classifieds</p><h1>Job board</h1><p>@include('layouts.partials.local-time', ['value' => now(), 'format' => 'day']) &middot; {{ $jobs->total() }} open {{ Str::plural('position', $jobs->total()) }}</p>
        @if(auth()->user()->role === 'client')<button type="button" class="btn paper-action" data-open-dialog="post-job">Post an opening <span aria-hidden="true">+</span></button>@endif
    </header>
@include('marketplace.partials.freelancer-page-stats')
    <form class="record-filters" method="GET" action="{{ route('jobs.index') }}">
        <label class="record-filter-search">Search openings<input class="form-control" type="search" name="job_search" value="{{ request('job_search') }}" placeholder="Job title or company" maxlength="140"></label>
        <noscript><button class="btn btn-primary">Search</button></noscript>
    </form>
    <div class="job-edition">
        @forelse($jobs as $job)
            <article class="job-listing">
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
@if(auth()->user()->role === 'client')
<dialog class="terms-dialog glass-surface" id="post-job" aria-labelledby="post-job-heading" @if($errors->hasAny(['title','description'])) data-auto-dialog @endif>
    <div class="terms-dialog-header"><h2 id="post-job-heading">Post an opening</h2><form method="dialog"><button class="round-arrow" aria-label="Close job form">&times;</button></form></div>
    <div class="terms-dialog-body">
        <form class="form-grid" method="POST" action="{{ route('jobs.store') }}">@csrf
            <label>Title<input class="form-control" name="title" maxlength="150" value="{{ old('title') }}" required></label>
            <label>Description<textarea class="form-control" name="description" maxlength="6000" required>{{ old('description') }}</textarea></label>
            <button class="btn btn-primary">Post job</button>
        </form>
    </div>
</dialog>
@endif
@endsection
