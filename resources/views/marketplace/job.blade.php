@extends('layouts.app')

@section('title', 'Job opening')

@section('content')
<article class="job-paper job-detail">
    <a class="paper-link page-back" href="{{ route('jobs.index') }}">&larr; Back to job board</a>
    <header class="job-masthead">
        @include('marketplace.partials.job-company')
        <h1>{{ $job->title }}</h1>
    </header>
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
            <form class="form-grid" method="POST" action="{{ route('jobs.apply', $job) }}">@csrf
                <label>Cover letter<textarea class="form-control" name="cover_letter" maxlength="4000" required>{{ old('cover_letter') }}</textarea></label>
                <button class="btn paper-action">Apply with profile CV</button>
            </form>
        @endif
    @endif
    @if($applications)
        <section id="job-applicants" class="job-applicants">
            <h2>Applicants <small>{{ $applications->total() }}</small></h2>
            @if($canCompare && $applications->count() > 1)
                <details class="panel applicant-comparison mb-3">
                    <summary>Compare applicants on this page</summary>
                    <div class="table-responsive mt-3">
                        <table class="table">
                            <tbody>
                                <tr><th scope="row">Applicant</th>
                                    @foreach($applications as $application)
                                        <td><a href="{{ route('talent.show', $application->freelancer_id) }}">{{ $application->freelancer->full_name }}</a></td>
                                    @endforeach
                                </tr>
                                <tr><th scope="row">Applied</th>
                                    @foreach($applications as $application)
                                        <td>@include('layouts.partials.local-time', ['value' => $application->created_at])</td>
                                    @endforeach
                                </tr>
                                <tr><th scope="row">Cover letter</th>
                                    @foreach($applications as $application)
                                        <td>{{ $application->cover_letter }}</td>
                                    @endforeach
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </details>
            @endif
            @forelse($applications as $application)
                <article class="job-applicant">
                    @include('marketplace.partials.user-avatar', ['person' => $application->freelancer])
                    <div><h3><a class="paper-link" href="{{ route('talent.show', $application->freelancer_id) }}">{{ $application->freelancer->full_name }}</a></h3>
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
