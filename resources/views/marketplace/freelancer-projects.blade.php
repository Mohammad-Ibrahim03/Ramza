@extends('layouts.app')
@section('title', 'Projects')
@section('content')
<header class="panel workspace-banner">
    <h1>Projects</h1>
    <a class="btn btn-outline-primary" href="{{ route('calendar.index') }}">Open calendar &nearr;</a>
</header>
@if($deferWorkspace ?? false)
    @include('marketplace.partials.workspace-skeleton')
@else
    @include('marketplace.partials.freelancer-project-data')
@endif
@endsection