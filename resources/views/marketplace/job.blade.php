@extends('layouts.app')

@section('title', 'Job opening')

@section('content')
<article class="job-paper job-detail">
    <a class="paper-link page-back" href="{{ route('jobs.index') }}">&larr; Back to job board</a>
    <header class="job-masthead">
        @include('marketplace.partials.job-company')
        <h1>{{ $job->title }}</h1>
    </header>
@include('marketplace.partials.freelancer-page-stats')
    <p class="message">{{ $job->description }}</p>
    @if($job->client_id === auth()->id())
        <button class="btn btn-outline-primary" type="button" data-open-dialog="edit-opening">Edit opening</button>
        <dialog class="operation-dialog" id="edit-opening" aria-labelledby="edit-opening-heading" @if($errors->hasAny(['title','description'])) data-auto-dialog @endif>
            <form method="dialog" class="dialog-close"><button class="btn btn-outline-primary" aria-label="Close">&times;</button></form>
            <h2 id="edit-opening-heading">Edit opening</h2>
            <form class="form-grid" method="POST" action="{{ route('jobs.update', $job) }}">@csrf @method('PATCH')
                <label>Title<input class="form-control" name="title" maxlength="150" value="{{ old('title', $job->title) }}" required></label>
                <label>Description<textarea class="form-control" name="description" maxlength="6000" rows="6" required>{{ old('description', $job->description) }}</textarea></label>
                <button class="btn btn-primary">Save changes</button>
            </form>
        </dialog>
        @include('marketplace.partials.delete-entry', ['dialogId' => 'delete-opening', 'deleteUrl' => route('jobs.destroy', $job), 'entryLabel' => 'opening'])
    @endif
    @if(auth()->user()->role === 'freelancer')
        @if($hasApplied)
            <p><span class="paper-badge">Application submitted</span></p>
        @else
            <form class="form-grid" method="POST" action="{{ route('jobs.apply', $job) }}" enctype="multipart/form-data">@csrf
                <label>Cover letter<textarea class="form-control" name="cover_letter" maxlength="4000" required>{{ old('cover_letter') }}</textarea></label>
                <label>CV (PDF, up to 10 MB)<input class="form-control" type="file" name="cv" accept="application/pdf,.pdf" aria-describedby="job-cv-help"></label>
                <small id="job-cv-help">If you leave this empty, we use the CV saved in My Work.</small>
                <button class="btn paper-action">Submit application</button>
            </form>
        @endif
    @endif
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
