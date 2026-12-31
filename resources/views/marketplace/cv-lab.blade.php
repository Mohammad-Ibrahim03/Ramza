@extends('layouts.app')
@section('title','CV Lab')
@push('styles')
<link rel="stylesheet" href="{{ \App\Support\PageAsset::url('css/cv-lab.css', '?v=steps3') }}">
<script src="{{ \App\Support\PageAsset::url('js/cv-lab.js', '?v=suggestions5') }}" defer></script>
@endpush
@section('content')
<header class="panel workspace-banner">
    <p class="eyebrow">Freelancer workspace</p><h1>CV Lab</h1>
    <p data-help-tip="cv">Build a single-column, ATS-friendly CV from your profile and selected work.</p>
</header>
<section class="cv-lab" data-reader="{{ route('cv-lab.read') }}" data-adopt="{{ route('cv-lab.adopt') }}">
    <div class="panel cv-import">
        <div><h2>Start with your CV</h2><p>Text PDFs only, up to 10 MB. Review suggestions before using them. Imported files are not saved.</p></div>
        <div class="actions">
            @if($profile->cv_url)<button type="button" class="btn btn-outline-primary" data-read-current>Read profile CV</button>@endif
            <label class="btn btn-outline-primary">Import PDF<input class="visually-hidden" type="file" accept="application/pdf" data-import></label>
        </div>
        <p role="status" data-read-status></p>
        <button class="btn btn-outline-primary" type="button" data-alternatives data-open-dialog="cv-suggestions" hidden>Suggestions</button>
        <dialog id="cv-suggestions" class="terms-dialog" aria-labelledby="suggestions-title">
            <div class="terms-dialog-header"><h2 id="suggestions-title">Suggestions</h2>
                <form method="dialog"><button class="round-arrow" aria-label="Close suggestions">&times;</button></form>
            </div>
            <div class="terms-dialog-body" data-suggestions></div>
        </dialog>
    </div>
    <div class="cv-columns">
        <form class="cv-editor" method="post" autocomplete="off">@csrf
            <section class="panel">
                <h2>Basics</h2>
                <p>Edits stay on this page. Your account details will not change.</p>
                <div class="cv-grid">
                @foreach(array_slice($fields,0,6) as $key=>[$label,$limit])
                    <label>{{ $label }}
                        <input class="form-control" type="{{ ['email'=>'email','website'=>'url','phone'=>'tel'][$key] ?? 'text' }}" name="{{ $key }}" data-field="{{ $label }}" value="{{ $values[$key] ?? '' }}" maxlength="{{ $limit }}" @required(in_array($key,['name','email'])) dir="auto" placeholder="{{ $key==='phone'?'Add a phone number':$label }}">
                    </label>
                @endforeach
                </div>
            </section>
            @foreach(['summary'=>'Summary','skills'=>'Skills','projects'=>'Selected projects'] as $key=>$title)
                <section class="panel">
                    <h2>{{ $title }}</h2>
                    @if($key==='projects')
                        <p>Only include work you have permission to share. Describe your role and results.</p>
                        <div data-projects></div>
                        @if($work->isNotEmpty() || $completed->isNotEmpty())
                    <div><label>Add a project<select class="form-select" data-project>
                        <option value="">Choose a project</option>
                        <optgroup label="Public portfolio">
                            @foreach($work as $item)<option value="{{ $item->title.($item->description ? "\n".Str::limit(Str::squish($item->description), 220) : '') }}">{{ $item->title }}</option>@endforeach
                        </optgroup>
                        <optgroup label="Completed work">
                            @foreach($completed as $title)<option>{{ $title }}</option>@endforeach
                        </optgroup>
                    </select></label>
                    </div>
                        @endif
                        <details><summary>Edit or add projects manually</summary><small>Put the title first, then one achievement per line. Leave a blank line between projects.</small>
                    @elseif($key==='skills')
                        <div class="cv-tags"><div data-skills></div>
                            <input data-new-skill placeholder="+ Add skill" aria-label="Add skill" maxlength="100">
                        </div>
                    @endif
                    <textarea class="form-control" aria-label="{{ $title }}" rows="{{ $key==='projects'?6:5 }}" name="{{ $key }}" maxlength="{{ $fields[$key][1] }}" data-field="{{ $fields[$key][0] }}" dir="auto" @if($key==='skills') hidden @endif>{{ $values[$key] ?? '' }}</textarea>
                    @if($key==='projects')</details>@endif
                </section>
            @endforeach
            <section class="panel">
                <h2>More sections</h2>
                <p>Optional, but they make the CV stronger.</p>
                <div class="cv-grid">
                    @foreach(['experience','education','certifications','languages'] as $key)
                        <div class="cv-extra">
                            <strong>{{ $fields[$key][0] }}</strong>
                            <p>Nothing added yet.</p>
                            <button type="button" class="btn btn-outline-primary">+ Add {{ Str::singular($key) }}</button>
                            <textarea hidden class="form-control" aria-label="{{ $fields[$key][0] }}" rows="5" name="{{ $key }}" maxlength="{{ $fields[$key][1] }}" data-field="{{ $fields[$key][0] }}" dir="auto">{{ $values[$key] ?? '' }}</textarea>
                        </div>
                    @endforeach
                </div>
            </section>
            <div class="actions" data-steps hidden>
                <button type="button" class="btn btn-outline-primary" data-back>Back</button>
                <strong aria-live="polite" data-step></strong>
                <button type="button" class="btn btn-primary" data-next>Next</button>
            </div>
        </form>
        <div class="cv-output">
            <div class="panel cv-tools">
                <div class="cv-progress">
                    <svg width="64" height="64" viewBox="0 0 64 64" aria-hidden="true">
                        <circle cx="32" cy="32" r="26" />
                        <circle cx="32" cy="32" r="26" pathLength="100" data-ring transform="rotate(-90 32 32)" />
                    </svg>
                    <div><h2>Live preview</h2><strong data-count></strong></div>
                </div>
                <p data-missing></p><div class="cv-tags" data-gaps></div>
            </div>
            <article class="cv-paper" aria-label="CV preview"></article>
        </div>
    </div>
    <section class="panel cv-tools" data-export>
        <h2>Review and export</h2>
                <div class="actions">
                    <button type="button" class="btn btn-primary" data-download="{{ route('cv-lab.download','pdf') }}" data-format="pdf">Download PDF</button>
                    <button type="button" class="btn btn-outline-primary" data-download="{{ route('cv-lab.download','docx') }}" data-format="docx">Word (.docx)</button>
                </div>
                <p class="cv-notice"><strong>Downloads do not update your profile CV.</strong> Use the button below to replace it. Your CV will stay {{ $profile->public_cv ? 'public' : 'private' }}.</p>
                <label class="choice"><input type="checkbox" data-sync> Also replace my profile skills with the skills above</label>
                <button type="button" class="btn btn-outline-primary" data-approve>Use this PDF on my profile</button>
                <p role="status" data-status></p>
    </section>
</section>
@endsection
