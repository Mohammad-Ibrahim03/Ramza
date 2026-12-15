@extends('layouts.app')

@section('title', 'Applicant review')

@section('content')
<section class="section">
    <a class="text-link page-back" href="{{ route('jobs.show', $job) }}#job-applicants">&larr; Back to applicants</a>
    <header class="panel workspace-banner">
        <h1>Applicant review</h1>
        <p>{{ $job->title }}</p>
    </header>

    @if(!$criteria)
        <p class="panel" role="status">No review criteria are available. Check the AI connection or add specific skills and qualifications to the opening, then try again.</p>
    @else
        <p>Scores show the share of job requirements with a matching term in the CV. Review the original CV before making a decision.</p>
        <div class="actions" aria-label="Job requirements">
            @foreach($criteria as $requirement)<span class="pill">{{ $requirement['label'] }}</span>@endforeach
        </div>

        <div class="tile-grid">
            @php \App\Support\ProfileUrl::preload($ranked->pluck('application.freelancer_id')->merge(collect($unreadable)->pluck('freelancer_id'))); @endphp
            @forelse($ranked as $entry)
                @php($application = $entry['application'])
                <article class="panel">
                    <div class="section-head">
                        <h2><a class="text-link" href="{{ \App\Support\ProfileUrl::to($application->freelancer_id) }}">{{ $application->freelancer->full_name }}</a></h2>
                        <span class="pill">{{ $entry['score'] }}% match</span>
                    </div>
                    @if($entry['score'] > 0 && $entry['score'] === $ranked->first()['score'])<p>Highest documented match</p>@endif
                    <h3>Matched in CV</h3>
                    @if($entry['matched'])
                        <ul>@foreach($entry['matched'] as $match)<li>{{ $match['label'] }} · <q>{{ $match['evidence'] }}</q></li>@endforeach</ul>
                    @else <p>No matching terms found.</p> @endif
                    @if($entry['missing'])<p><strong>Needs verification:</strong> {{ implode(', ', $entry['missing']) }}</p>@endif
                    <a class="btn btn-outline-primary" href="{{ URL::temporarySignedRoute('jobs.download', now()->addMinutes(15), [$job, $application]) }}">Download CV</a>
                </article>
            @empty
                <p class="panel">No readable CVs were scored. Check the PDF text extraction setup or review the originals.</p>
            @endforelse
        </div>

        @if($unreadable->isNotEmpty())
            <section class="panel section">
                <h2>Review manually</h2>
                <p>These CVs could not be read. They were left out of the ranking.</p>
                <ul>
                    @foreach($unreadable as $application)
                        <li>{{ $application->freelancer->full_name }}
                            @if($application->cv_path)
                                <a class="text-link" href="{{ URL::temporarySignedRoute('jobs.download', now()->addMinutes(15), [$job, $application]) }}">Download CV</a>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif
    @endif
</section>
@endsection
