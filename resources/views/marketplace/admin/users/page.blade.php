@extends('layouts.app')
@php
    $pageLabel = match ($screen) {
        'detail' => 'User details',
        'form' => $user->exists ? 'Edit account' : 'Create client account',
        default => 'Users',
    };
@endphp
@section('title', $pageLabel.' | Admin')
@section('admin-glass', '1')
@section('content')
<div class="admin-console" data-sidebar-shell="admin" data-sidebar-breakpoint="730">
    @include('marketplace.admin.navigation')
    <div class="admin-section-body">
        @include('marketplace.admin.topbar')
        @include('layouts.partials.feedback')
        @include('marketplace.admin.page-stats')
        @include('marketplace.admin.users.'.$screen)
    </div>
</div>
@endsection
