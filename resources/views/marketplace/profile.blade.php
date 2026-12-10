@extends('layouts.app')

@section('title', $user->full_name)
@section('main-class', 'container page-content profile-page')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/marketplace-reactions.css') }}">
@endpush

@section('content')
<div class="profile-full" data-profile-workspace>
    <header class="profile-toolbar">
        <div class="profile-crumb"><a href="{{ route('talent.index') }}">Find talent</a><span aria-hidden="true">/</span><span>{{ $user->full_name }}</span></div>
    </header>
    @include('marketplace.profile.content')
</div>
<script src="{{ asset('js/profile.js') }}" defer></script>
<script src="{{ asset('js/reactions.js') }}" defer></script>
@endsection
