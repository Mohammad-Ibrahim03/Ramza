@extends('layouts.app')

@section('title', 'Job opening')
@push('styles')
<link rel="stylesheet" href="{{ asset('css/job-opening.css') }}?v=3">
@endpush

@section('content')
@php
    $fields = \App\Support\JobBrief::fields($job);
    $groups = \App\Support\JobBrief::groups($fields);
    $timing = $groups['Schedule and budget'] ?? [];
    $highlights = array_filter([
        isset($fields['budget']) ? 'Fixed budget USD '.$fields['budget'] : null,
        $fields['arrangement'] ?? null, $fields['delivery'] ?? null, $timing['Revisions'] ?? null,
    ], fn ($item) => filled($item));
    $freelancer = auth()->user()->role === 'freelancer';
@endphp
<article class="opening">
    <a class="text-link page-back" href="{{ route('jobs.index') }}">&larr; Back to job board</a>
    <header class="opening-card opening-hero">
        @include('marketplace.partials.job-company')
        <h1>{{ $fields['title'] }}@if(filled($fields['location'] ?? null)) <span>|</span> {{ $fields['location'] }}@endif</h1>
        @if($highlights)
            <div class="opening-tags">@foreach($highlights as $tag)<span>{{ $tag }}</span>@endforeach</div>
        @endif
    </header>
    <div @class(['opening-layout', 'with-application'=>$freelancer])>
        <div class="opening-card opening-copy">
            @if(filled($fields['overview'] ?? null))
                <section><h2>Overview</h2><p class="opening-lead" dir="auto">{{ $fields['overview'] }}</p></section>
            @endif
            @isset($groups['Deliverables'])
                <section><h2>Deliverables</h2>
                    <ul class="opening-checks">
                        @foreach($groups['Deliverables'] as $line)<li>{{ $line }}</li>@endforeach
                    </ul>
                </section>
            @endisset
            @isset($groups['Requirements'])
                <section><h2>Requirements</h2>
                    <div class="opening-tiles">
                        @foreach($groups['Requirements'] as $label => $text)
                            <div><strong>{{ $label }}</strong>{{ $text }}</div>
                        @endforeach
                    </div>
                </section>
            @endisset
            @if($timing)
                <section><h2>Schedule and budget</h2>
                    <div class="opening-tiles opening-timing">
                        @foreach($timing as $label => $text)
                            <div><small>{{ $label }}</small><strong>{{ $text }}</strong></div>
                        @endforeach
                    </div>
                </section>
            @endif
            @if(isset($groups['How to apply']) || isset($groups['Application note']))
                <section><h2>How to apply</h2>
                    @isset($groups['How to apply'])
                        <ol class="opening-steps">
                            @foreach($groups['How to apply'] as $line)<li>{{ $line }}</li>@endforeach
                        </ol>
                    @endisset
                    @isset($groups['Application note'])<p>{{ $fields['note'] }}</p>@endisset
                </section>
            @endif
    @if($job->client_id === auth()->id())
        <button class="btn btn-outline-primary" type="button" data-editor-toggle="edit-opening" aria-controls="edit-opening" aria-expanded="false">@include('layouts.partials.icon', ['icon'=>'edit']) Edit opening</button>
        @include('marketplace.partials.job-form', ['openingJob' => $job])
        @include('marketplace.partials.delete-entry', ['dialogId' => 'delete-opening', 'deleteUrl' => route('jobs.destroy', $job), 'entryLabel' => 'opening', 'withIcon'=>true])
    @endif
        </div>
        @if($freelancer)
        <aside class="opening-side">
            @include('marketplace.partials.freelancer-page-stats')
            <section class="opening-card opening-apply">
            @if($hasApplied)
                <h2>Application submitted</h2>
                <details @if($errors->any()) open @endif>
                    <summary class="btn btn-outline-primary">@include('layouts.partials.icon', ['icon'=>'edit']) Edit application</summary>
            @else
                <h2>Apply for this job</h2>
                @isset($groups['How to apply'])<p>{{ Str::limit(implode(' · ', $groups['How to apply']), 130) }}</p>@endisset
            @endif
            <form class="form-grid" method="POST" action="{{ $hasApplied ? route('jobs.application.update', [$job, $myApplication]) : route('jobs.apply', $job) }}" enctype="multipart/form-data">@csrf
                @if($hasApplied) @method('PATCH') @endif
                <label>Cover letter<textarea class="form-control" name="cover_letter" rows="5" placeholder="Introduce yourself and share relevant work…" maxlength="4000" required>{{ old('cover_letter', $myApplication?->cover_letter) }}</textarea></label>
                <label>CV (PDF, up to 10 MB)<input class="form-control" type="file" name="cv" accept="application/pdf,.pdf" aria-describedby="job-cv-help"></label>
                <small id="job-cv-help">{{ $hasApplied ? 'Leave empty to keep your submitted CV.' : 'If you leave this empty, we use the CV saved in My Work.' }}</small>
                <button class="btn btn-primary">{{ $hasApplied ? 'Save changes' : 'Submit application' }}</button>
            </form>
            @if($hasApplied)
                </details>
                @include('marketplace.partials.delete-entry', ['dialogId'=>'withdraw-application', 'entryLabel'=>'application', 'deleteUrl'=>route('jobs.application.destroy', [$job, $myApplication]), 'withIcon'=>true, 'deleteHint'=>'This withdraws your application and removes its CV from the applicant list. Your profile CV stays unchanged.'])
            @endif
            </section>
        </aside>
        @endif
    </div>
    @if($applications)
        <section id="job-applicants" class="job-applicants">
            <h2>Applicants <small>{{ $applications->total() }}</small></h2>
            @if($canCompare && $applications->total() > 1)
                <div class="panel mb-3">
                    <h3>@include('layouts.partials.icon', ['icon' => 'checklist']) AI-assisted CV review</h3>
                    <p>Compare submitted PDFs against this opening. See matched requirements and what still needs manual review.</p>
                    <form method="POST" action="{{ route('jobs.compare', $job) }}">@csrf
                        <button class="btn btn-outline-primary">Compare CVs</button>
                    </form>
                </div>
            @endif
            @php \App\Support\ProfileUrl::preload($applications->pluck('freelancer_id')); @endphp
            @forelse($applications as $application)
                <article class="job-applicant">
                    @include('marketplace.partials.user-avatar', ['person' => $application->freelancer])
                    <div><h3><a class="paper-link" href="{{ \App\Support\ProfileUrl::to($application->freelancer_id) }}">{{ $application->freelancer->full_name }}</a></h3>
                        @include('layouts.partials.local-time', ['value' => $application->created_at])
                        <p class="message">{{ $application->cover_letter }}</p>
                    </div>
                </article>
            @empty
                <p>No applications yet.</p>
            @endforelse
            {{ $applications->links() }}
        </section>
    @endif
</article>
@endsection
