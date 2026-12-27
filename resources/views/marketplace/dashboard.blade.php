@extends('layouts.app')

@section('title', 'Workspace')
@section('main-class', 'container page-content operation-page')

@section('content')
<header class="panel workspace-banner">
    <p class="eyebrow">{{ auth()->user()->role === 'client' ? 'Client workspace' : 'Freelancer workspace' }}</p>
    <h1>Welcome back, {{ str(auth()->user()->full_name)->before(' ') }}.</h1>
    <p>Follow your projects from deposit through delivery and review.</p>
</header>
<nav class="client-workspace-shortcuts" aria-label="Workspace shortcuts">
    <a class="btn btn-outline-primary" href="{{ route('home') }}" @if(!request()->filled('status')) aria-current="page" @endif>
        @include('layouts.partials.icon', ['icon' => 'overview']) Workspace
    </a>
    <a class="btn btn-outline-primary" href="{{ route('account.show') }}">
        @include('layouts.partials.icon', ['icon' => 'settings']) Account settings
    </a>
    @if(auth()->user()->canBrowseJobs())
    <a class="btn btn-outline-primary" href="{{ route('jobs.index') }}">
        @include('layouts.partials.icon', ['icon' => 'workspace']) Job board
    </a>
    @endif
    <a class="btn btn-outline-primary" href="{{ route('support.index') }}">
        @include('layouts.partials.icon', ['icon' => 'message']) Support
    </a>
</nav>
@if($deferWorkspace ?? false)
    @include('marketplace.partials.workspace-skeleton')
@else
    @include('marketplace.partials.client-workspace-data')
@endif
@endsection
