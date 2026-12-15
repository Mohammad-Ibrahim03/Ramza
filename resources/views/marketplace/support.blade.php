@extends('layouts.app')

@section('title', 'Support')

@section('content')
<header class="panel workspace-banner"><h1>My project support</h1><p>View cases for projects you’re part of, reply to support, or open a dispute during work, after delivery or within 24 hours of release.</p>
    @if($project)<a class="text-link" href="{{ route('support.index') }}">View all my project tickets</a>@endif
</header>
@include('marketplace.partials.freelancer-page-stats')
@if($project)
<section class="panel section"><h2>{{ $project->proposal->displayTitle() }}</h2>
    @include('marketplace.partials.support-references', ['project' => $project, 'ticket' => $ticket])
    @if($ticket)
        <p><span class="pill">{{ Str::headline($ticket->status) }}</span></p>
        <a class="btn btn-primary" href="{{ route('tickets.show', $ticket) }}">Open support conversation &nearr;</a>
    @endif
    @if($canOpen)
        @include('marketplace.partials.dispute-form')
    @elseif(!$ticket)
        <p>Disputes are available during active work, while waiting for final payment and within 24 hours of release.</p>
        <a class="text-link page-back" href="{{ route('projects.show', $project) }}">Back to project &nearr;</a>
    @endif
</section>
@endif
@include('marketplace.partials.support-conversations')
@endsection
