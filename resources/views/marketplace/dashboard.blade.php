@extends('layouts.app')

@section('title', 'Workspace')
@section('main-class', 'container page-content operation-page')

@section('content')
<div class="client-inbox-tools" aria-label="Workspace inbox">
    @include('layouts.partials.messages-button')
    @include('layouts.partials.notifications')
</div>
<header class="panel workspace-banner">
    <p class="eyebrow">{{ auth()->user()->role === 'client' ? 'Client workspace' : 'Freelancer workspace' }}</p>
    <h1>Welcome back, {{ str(auth()->user()->full_name)->before(' ') }}.</h1>
    <p>Follow your projects from deposit through delivery and review.</p>
    <nav class="actions" aria-label="Workspace shortcuts">
        <a class="btn btn-outline-primary" href="{{ route('jobs.index') }}">Job board</a>
        <a class="btn btn-outline-primary" href="{{ route('support.index') }}">Support</a>
    </nav>
</header>
@if($deferWorkspace ?? false)
    @include('marketplace.partials.workspace-skeleton')
@else
    @include('marketplace.partials.client-workspace-data')
@endif
@endsection
