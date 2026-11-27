<!doctype html>
<html lang="en" data-bs-theme="dark" data-timezone="{{ auth()->user()?->timezone }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#11101b">
    <title>@yield('title', 'Creative talent from Jordan') | RAMZA</title>
    <link rel="icon" type="image/png" sizes="96x96" href="{{ asset('images/ramza-icon.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/ramza-icon.png') }}">
    @if(file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/sass/app.scss', 'resources/js/app.js'])
    @else
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    @endif
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&amp;family=Bricolage+Grotesque:wght@500;600;700;800&amp;display=swap">
    <link rel="stylesheet" href="{{ asset('css/sanaa.css') }}?v=content-motion">
    <link rel="stylesheet" href="{{ asset('css/marketplace.css') }}">
    <link rel="stylesheet" href="{{ asset('css/experience.css') }}?v=membership-tiers">
    <link rel="stylesheet" href="{{ asset('css/operations.css') }}?v=inbox-counters">
    <link rel="stylesheet" href="{{ asset('css/scroll-reveal.css') }}">
    @hasSection('admin-glass')
        <link rel="stylesheet" href="{{ asset('css/admin-glass.css') }}">
    @endif
    @if(request()->routeIs('talent.show'))<link rel="stylesheet" href="{{ asset('css/profile.css') }}?v=page-gutters">@endif
    @php
        $freelancerShell = auth()->user()?->role === 'freelancer' && request()->routeIs(
            'home', 'workspace.projects', 'calendar.*', 'portfolio.edit', 'portfolio.create', 'conversations.*', 'jobs.*',
            'subscriptions.*', 'support.*', 'tickets.*', 'projects.*', 'proposals.*', 'notifications.*', 'account.*', 'account-data.*'
        );
    @endphp
    @if($freelancerShell)
        <link rel="stylesheet" href="{{ asset('css/freelancer-workspace.css') }}?v=collapse">
        <link rel="stylesheet" href="{{ asset('css/project-pulse.css') }}?v=assistant-icon">
        <script src="{{ asset('js/project-pulse.js') }}?v=account-timezone" defer></script>
    @endif
    @if(auth()->check())
        <link rel="stylesheet" href="{{ asset('css/workspace-loading.css') }}">
        <script src="{{ asset('js/workspace-loading.js') }}" defer></script>
    @endif
    @stack('styles')
    <script src="{{ asset('js/local-time.js') }}?v=account-timezone" defer></script>
    <script src="{{ asset('js/interface.js') }}?v=workspace-controls" defer></script>
    <script src="{{ asset('js/money-inputs.js') }}" defer></script>
    @auth
        <script src="{{ asset('js/inbox-updates.js') }}" defer data-inbox-url="{{ route('notifications.summary') }}"></script>
    @endauth
    <script src="{{ asset('js/scroll-reveal.js') }}" defer></script>
</head>
@php
    $viewer = auth()->user();
    $publicPage = request()->routeIs('landing', 'about', 'talent.*', 'terms', 'applications.*');
    $workspace = $viewer && !$publicPage;
    $clientSidebar = $viewer?->role === 'client' && request()->routeIs('home', 'account.show', 'account-data.*');
@endphp
<body @class(['landing-page' => request()->routeIs('landing'), 'workspace-page' => $workspace && !$freelancerShell && !View::hasSection('admin-glass'), 'admin-glass-page' => View::hasSection('admin-glass'), 'freelancer-shell-page' => $freelancerShell])>
<a class="skip-link" href="#main">Skip to content</a>
@hasSection('admin-glass')
    <main class="admin-stage" id="main">
        @yield('content')
    </main>
@elseif($freelancerShell)
    <div class="freelancer-workspace-shell" data-freelancer-shell>
        @include('marketplace.partials.freelancer-sidebar')
        <div class="freelancer-workspace-body">
            @include('marketplace.partials.freelancer-topbar')
            <main class="@yield('main-class', 'container page-content') freelancer-workspace-main" id="main">
                @include('layouts.partials.feedback')
                @yield('content')
            </main>
        </div>
    </div>
    @include('marketplace.partials.project-pulse')
@else
<div class="app-shell">
    @include('layouts.partials.landing-navigation')
    <div class="app-content">
        @if($workspace)
            <nav class="workspace-top" aria-label="Breadcrumb">
                <ol class="workspace-breadcrumb">
                    <li><a href="{{ route('home') }}">Workspace</a></li>
                    @if(request()->routeIs('jobs.show'))
                        <li><span aria-hidden="true">/</span> <a href="{{ route('jobs.index') }}">Job board</a></li>
                    @endif
                    <li aria-current="page"><span aria-hidden="true">/</span> @yield('title', 'Overview')</li>
                </ol>
            </nav>
        @endif
        @if($clientSidebar)
        <div class="container client-workspace-grid">
            <aside class="panel client-workspace-nav" aria-label="Client workspace">
                <a href="{{ route('home') }}">@include('layouts.partials.icon', ['icon' => 'overview']) Workspace</a>
                <a href="{{ route('account.show') }}" @if(request()->routeIs('account.show', 'account-data.*')) aria-current="page" @endif>@include('layouts.partials.icon', ['icon' => 'settings']) Account settings</a>
            </aside>
        @endif
        <main class="@yield('main-class', 'container page-content')" id="main">
            @include('layouts.partials.feedback')
            @yield('content')
        </main>
        @if($clientSidebar)</div>@endif
        @include('layouts.partials.footer')
    </div>
</div>
@endif
<button type="button" class="scroll-top" aria-label="Back to top" data-scroll-top hidden>
    <svg viewBox="0 0 48 48" aria-hidden="true"><circle cx="24" cy="24" r="21" pathLength="100"></circle><circle cx="24" cy="24" r="21" pathLength="100" data-scroll-ring></circle></svg>
    <span aria-hidden="true">&uarr;</span>
</button>
<dialog class="terms-dialog glass-surface" aria-labelledby="confirm-action-title" data-action-dialog>
    <div class="terms-dialog-header"><h2 id="confirm-action-title">Confirm action</h2></div>
    <div class="terms-dialog-body">
        <p data-action-message></p>
        <form method="dialog" class="actions">
            <button class="btn btn-outline-primary" value="cancel" autofocus>Go back</button>
            <button class="btn btn-outline-danger" value="confirm">Confirm</button>
        </form>
    </div>
</dialog>
<dialog class="terms-dialog glass-surface" aria-labelledby="terms-dialog-title" data-terms-dialog>
    <div class="terms-dialog-header"><h2 id="terms-dialog-title">Project terms</h2><form method="dialog"><button type="submit" class="round-arrow" aria-label="Close terms" autofocus>&times;</button></form></div>
    <div class="terms-dialog-body">@include('marketplace.partials.terms-content')</div>
</dialog>
@if($viewer?->role !== 'admin')
    <aside hidden class="consent-panel" id="analytics-consent" aria-label="Analytics preferences">
        <p>Allow usage analytics?</p>
        <button type="button" class="btn btn-primary" data-choice="yes">Allow</button>
        <button type="button" class="btn btn-outline-primary" data-choice="no">Decline</button>
    </aside>
    <script src="{{ asset('js/analytics.js') }}?v=profile-impressions" defer data-endpoint="{{ route('analytics.store') }}"></script>
@endif
</body>
</html>
