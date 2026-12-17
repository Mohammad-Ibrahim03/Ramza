@extends('layouts.app')
@section('title', 'My work')
@section('content')
<header class="panel work-studio-hero">
    <div><p class="eyebrow">Freelancer workspace</p><h1>My work</h1><p>Manage the work, profile details, and services clients see.</p></div>
    <div class="actions"><a class="btn btn-outline-primary" href="{{ route('cv-lab.index') }}">CV Lab</a>
    <a class="btn btn-outline-primary" href="{{ \App\Support\ProfileUrl::to($profile->user_id) }}">View public profile &nearr;</a></div>
</header>
@include('marketplace.partials.freelancer-page-stats')
<nav class="studio-tabs studio-work-tabs" aria-label="My work sections">
    <a href="#portfolio">Portfolio</a><a href="#profile-details">Profile and CV</a><a href="#my-services">Services</a>
    <a class="btn btn-primary add-work" href="{{ route('portfolio.create') }}">
        <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><path d="M12 4v16M4 12h16"/></svg>
        Add work
    </a>
</nav>
<div class="studio-content work-overview">
    @include('marketplace.work.library')
    @include('marketplace.work.profile')
    @include('marketplace.work.services')
</div>
@endsection
