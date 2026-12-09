@extends('layouts.app')

@section('title', 'Support')

@section('content')
<header class="panel workspace-banner"><h1>My project support</h1><p>View cases for projects you’re part of, reply to support, or open a dispute during the review window.</p>
    @if($project)<a class="text-link" href="{{ route('support.index') }}">View all my project tickets</a>@endif
</header>
@include('marketplace.partials.freelancer-page-stats')
@if($project)
<section class="panel section"><h2>{{ $project->proposal->displayTitle() }}</h2>
    @include('marketplace.partials.support-references', ['project' => $project, 'ticket' => $ticket])
    @if($ticket)
        <p><span class="pill">{{ Str::headline($ticket->status) }}</span></p>
        <a class="btn btn-primary" href="{{ route('tickets.show', $ticket) }}">Open support conversation &nearr;</a>
    @elseif($canOpen)
        <form method="POST" class="form-grid" action="{{ route('tickets.store', $project) }}">@csrf
            <label>Tell support what happened<textarea name="reason" class="form-control" rows="4" maxlength="5000" required>{{ old('reason') }}</textarea></label>
            <button class="btn btn-primary">Open support ticket</button>
        </form>
    @else
        <p>A new dispute can be opened by the client during the project's review window.</p>
        <a class="text-link page-back" href="{{ route('projects.show', $project) }}">Back to project &nearr;</a>
    @endif
</section>
@endif
@include('marketplace.partials.support-conversations')
@endsection
