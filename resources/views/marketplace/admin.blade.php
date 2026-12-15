@extends('layouts.app')
@section('title', 'Admin dashboard')
@section('admin-glass', '1')
@section('content')
<div class="admin-console" data-sidebar-shell="admin" data-sidebar-breakpoint="730">
    @include('marketplace.admin.navigation')
    <div class="admin-section-body">
        @include('marketplace.admin.topbar')
        @include('layouts.partials.feedback')
        @if($deferWorkspace ?? false)
            @include('marketplace.partials.workspace-skeleton')
        @else
            @if(!empty($workload))
                @include('marketplace.admin.support-workload')
            @else
                @include('marketplace.admin.page-stats')
            @endif
            @include('marketplace.admin.'.(in_array($section, ['applications','disputes','projects'], true) ? 'queues' : $section))
        @endif
    </div>
</div>
@endsection
