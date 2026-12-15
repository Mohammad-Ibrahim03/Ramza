@extends('layouts.app')
@include('marketplace.work.assets')

@section('title', $user->full_name)
@section('main-class', 'container page-content profile-page')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/marketplace-reactions.css') }}?v=3">
@endpush

@section('content')
<div @class(["profile-full","case-page" => isset($item)]) data-profile-workspace data-profile-path="{{ $profile->profile_slug ? route('talent.short', $profile->profile_slug, false) : '' }}" data-talent-id="{{ $user->id }}">
    <header class="profile-toolbar">
        <div class="profile-crumb"><a href="{{ route('talent.index') }}">Find talent</a><span aria-hidden="true">/</span>@isset($item)
            <a href="{{ \App\Support\ProfileUrl::to($user) }}">{{ $user->full_name }}</a><span aria-hidden="true">/</span>
            <a class="page-back" href="{{ \App\Support\ProfileUrl::to([$user->id, 'section'=>'portfolio','layout'=>$display,'page'=>max(1,request()->integer('page',1))]) }}">Portfolio</a>
            @else<span>{{ $user->full_name }}</span>@endisset</div>
    </header>
    @include('marketplace.profile.content')
</div>
<script src="{{ asset('js/profile.js') }}" defer></script>
<script src="{{ asset('js/reactions.js') }}?v=story4" defer></script>
@endsection
