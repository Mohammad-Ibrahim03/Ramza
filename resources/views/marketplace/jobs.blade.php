@extends('layouts.app')

@section('title', 'Job board')
@section('main-class', 'container page-content operation-page')

@section('content')
<div class="job-paper">
    <header class="job-masthead"><p class="eyebrow">RAMZA classifieds</p><h1>Job board</h1><p>@include('layouts.partials.local-time', ['value' => now(), 'format' => 'day']) &middot; <span data-filter-total>{{ $jobs->total() }} open {{ Str::plural('position', $jobs->total()) }}</span></p>
        @if(auth()->user()->role === 'client')<button type="button" class="btn paper-action" data-editor-toggle="post-job" aria-controls="post-job" aria-expanded="false">Post an opening <span aria-hidden="true">+</span></button>@endif
    </header>
    @if(auth()->user()->role === 'client')
        @include('marketplace.partials.job-form', ['openingJob' => null])
    @endif
@include('marketplace.partials.freelancer-page-stats')
    <form class="record-filters" method="GET" action="{{ route('jobs.index') }}">
        @if($selectedCompany)
            <input type="hidden" name="company" value="{{ $selectedCompany->user_id }}">
            <a class="btn btn-outline-primary" href="{{ route('jobs.index', request()->only('job_search')) }}" aria-label="Remove company filter">
                {{ $selectedCompany->company_name }} &times;
            </a>
        @endif
        <label class="record-filter-search">Search openings<input class="form-control" type="search" name="job_search" value="{{ request('job_search') }}" placeholder="Job title or company" maxlength="140"></label>
        <noscript><button class="btn btn-primary">Search</button></noscript>
    </form>
    @include('marketplace.partials.jobs-results')
</div>
@endsection
