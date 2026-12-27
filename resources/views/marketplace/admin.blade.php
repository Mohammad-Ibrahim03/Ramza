@extends('layouts.app')
@php
    $portal = auth()->user()->role === 'support' ? 'Support' : 'Admin';
    $pageLabel = match ($section) {
        'overview' => 'Overview',
        'support' => 'Support',
        'support-ticket' => 'Ticket details',
        'application-review' => 'Review application',
        'project-detail' => 'Project details',
        'job-detail' => 'Job opening',
        'reported-reviews' => 'Reported reviews',
        'marketplace-records' => 'Marketplace records',
        'catalog' => 'Service catalog',
        'billing' => 'Plans and fees',
        'ads' => 'Landing ads',
        default => Str::ucfirst($section),
    };
@endphp
@section('title', $section === 'overview' || $pageLabel === $portal ? $portal.' dashboard' : $pageLabel.' | '.$portal)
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
            @elseif(!in_array($section, ['project-detail','support-ticket']))
                @include('marketplace.admin.page-stats')
            @endif
            @include('marketplace.admin.'.(in_array($section, ['applications','disputes','projects'], true) ? 'queues' : $section))
        @endif
    </div>
</div>
@endsection
