@extends('layouts.app')
@section('title', 'Admin dashboard')
@section('admin-glass', '1')
@section('content')
<div class="admin-console">
    @include('marketplace.admin.navigation')
    <div class="admin-section-body">
        @include('marketplace.admin.topbar')
        @include('layouts.partials.feedback')
        @if($deferWorkspace ?? false)
            @include('marketplace.partials.workspace-skeleton')
        @else
            @include('marketplace.admin.'.(in_array($section, ['applications','disputes','projects'], true) ? 'queues' : $section))
        @endif
    </div>
</div>
@endsection
