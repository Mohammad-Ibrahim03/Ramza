@extends('layouts.app')

@section('title', 'Job opening')
@push('styles')
<link rel="stylesheet" href="{{ \App\Support\PageAsset::url('css/job-opening.css', '?v=6') }}">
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
    @if($applications)
        <div class="hiring-layout">
        <div>
    @endif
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
            @if($applications && isset($groups['Requirements']))
                @foreach($groups['Requirements'] as $label => $text)
                    @php($items = preg_split('/[,;\r\n]+/u', $text, -1, PREG_SPLIT_NO_EMPTY))
                    <div class="hiring-skills">
                        <strong>{{ $label === 'You bring' ? 'Required skills' : $label }}</strong>
                        @if(count($items) && max(array_map('mb_strlen', $items)) <= 45)
                            <div class="opening-tags">@foreach($items as $item)<span>{{ trim($item) }}</span>@endforeach</div>
                        @else
                            <p dir="auto">{{ $text }}</p>
                        @endif
                    </div>
                @endforeach
            @elseif(isset($groups['Requirements']))
                <section><h2>Requirements</h2>
                    <div class="opening-tiles">
                        @foreach($groups['Requirements'] as $label => $text)
                            <div><strong>{{ $label }}</strong>{{ $text }}</div>
                        @endforeach
                    </div>
                </section>
            @endif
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
            @include('marketplace.partials.job-applicants')
        </div>
        <aside class="hiring-tools">
            <div class="opening-card">
                <h3>Manage opening</h3>
                <div class="actions">
                    <button class="btn btn-outline-primary" type="button" data-editor-toggle="edit-opening" aria-controls="edit-opening" aria-expanded="false">@include('layouts.partials.icon', ['icon'=>'edit']) Edit opening</button>
                    @include('marketplace.partials.delete-entry', ['dialogId' => 'delete-opening', 'deleteUrl' => route('jobs.destroy', $job), 'entryLabel' => 'opening', 'withIcon'=>true])
                </div>
            </div>
            @if($applications->total())
                <div class="opening-card">
                    <h3>Download all CVs</h3>
                    <p>Get the available PDF submissions from every page in one ZIP. Extract the PDFs before importing them into your hiring system. Use them only for this opening.</p>
                    <form method="POST" action="{{ route('jobs.export-cvs', $job) }}">
                        @csrf
                        <button class="btn btn-outline-primary">Download all CVs (ZIP)</button>
                    </form>
                    @error('cv_export')<p role="alert">{{ $message }}</p>@enderror
                </div>
            @endif
            @if($canCompare && $applications->total() > 1)
                <div class="opening-card review-tools">
                    <h3>@include('layouts.partials.icon', ['icon' => 'checklist']) AI-assisted CV review</h3>
                    <p>See which job requirements each CV mentions and what to check in an interview.</p>
                    <form class="actions" method="POST" action="{{ route('jobs.compare', $job) }}">
                        @csrf
                        <button class="btn btn-primary">Compare CVs</button>
                        <button type="button" class="btn btn-outline-primary" data-open-dialog="cv-help" aria-haspopup="dialog" aria-controls="cv-help">How we compare CVs</button>
                    </form>
                </div>
                <dialog class="terms-dialog" id="cv-help" aria-labelledby="cv-help-title">
                    <div class="terms-dialog-header">
                        <h2 id="cv-help-title">How we compare CVs</h2>
                        <form method="dialog"><button class="round-arrow" aria-label="Close explanation">&times;</button></form>
                    </div>
                    <div class="terms-dialog-body">
                        <h3>1. Start with your job ad</h3>
                        <p>Gemini helps pick up to 10 requirements from the job title and description. Check the list in the results. If the ad has no clear requirements, we cannot give a useful score.</p>
                        <h3>2. Look for evidence in each PDF</h3>
                        <p>RAMZA checks the submitted CV for words or phrases linked to each requirement. CVs stay on RAMZA during comparison. Cover letters, profile ratings and popularity do not affect the score.</p>
                        <h3>3. Count each requirement once</h3>
                        <p>Imagine you need customer service, cash handling, stock counts and gift wrapping. A CV mentioning the first three scores <strong>3 out of 4 · 75%</strong>. Each counts equally, even if one skill appears five times. Higher scores appear first.</p>
                        <h3>4. Check the details yourself</h3>
                        <p>A mention does not prove experience. A missing phrase may mean the applicant used different words. Ask about essential skills such as gift wrapping before deciding. If we cannot read a PDF, it goes to manual review without a score.</p>
                    </div>
                </dialog>
            @endif
        </aside>
        </div>
        @include('marketplace.partials.job-form', ['openingJob' => $job])
    @endif
</article>
@endsection
