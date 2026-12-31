<!doctype html>
<html lang="en" data-bs-theme="dark" data-timezone="{{ auth()->user()?->timezone }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <script defer src="{{ \App\Support\PageAsset::url('js/form-drafts.js', '?v=reload3') }}" data-session="{{ hash_hmac('sha256', session()->getId().'|'.auth()->id(), config('app.key')) }}" data-confirmed="{{ session('confirmed_draft') }}"></script>
    @auth
        @foreach(['/members/' => 'member', '/@' => 'profile', '/talent/' => 'profile', '/jobs/' => 'job-opening', '/workspace/calendar' => 'project-calendar', '/workspace/cv-lab' => 'cv-lab', '/projects/' => 'project-proof'] as $prefix => $style)
            <meta data-route-style="{{ $prefix }}" content="{{ \App\Support\PageAsset::url('css/'.$style.'.css') }}">
        @endforeach
    @endauth
    <meta name="theme-color" content="#11101b">
    <script src="{{ \App\Support\PageAsset::url('js/theme.js', '?v=site-wave-2') }}"></script>
    @include('layouts.partials.seo')
    <link rel="icon" type="image/png" sizes="96x96" href="{{ asset('images/ramza-icon.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/ramza-icon.png') }}">
    @if(file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/sass/app.scss', 'resources/js/app.js'])
    @else
        <link rel="stylesheet" href="{{ \App\Support\PageAsset::url('css/bootstrap-5.3.3.min.css') }}" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    @endif
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&amp;family=Bricolage+Grotesque:wght@500;600;700;800&amp;display=swap">
    <link rel="stylesheet" href="{{ \App\Support\PageAsset::url('css/sanaa.css', '?v=cookies2') }}">
    <link rel="stylesheet" href="{{ \App\Support\PageAsset::url('css/marketplace.css', '?v=transparent-wordmark') }}">
    <link rel="stylesheet" href="{{ \App\Support\PageAsset::url('css/experience.css', '?v=membership-icons') }}">
    <link rel="stylesheet" href="{{ \App\Support\PageAsset::url('css/operations.css', '?v=chat-company5') }}">
    <link rel="stylesheet" href="{{ \App\Support\PageAsset::url('css/scroll-reveal.css') }}">
    @hasSection('admin-glass')
        <link rel="stylesheet" href="{{ \App\Support\PageAsset::url('css/admin-glass.css', '?v=job-title2') }}">
    @endif
    @if(request()->routeIs('talent.show','talent.short'))<link rel="stylesheet" href="{{ \App\Support\PageAsset::url('css/profile.css', '?v=portfolio-picker-colors') }}">@endif
    @php
        $freelancerShell = auth()->user()?->role === 'freelancer' && request()->routeIs(
            'home', 'workspace.projects', 'cv-lab.*', 'calendar.*', 'portfolio.edit', 'portfolio.create', 'blocks.edit', 'conversations.*', 'jobs.*',
            'subscriptions.*', 'support.*', 'tickets.*', 'projects.*', 'proposals.*', 'notifications.*', 'account.*', 'account-data.*'
        );
    @endphp
    @if($freelancerShell)
        <link rel="stylesheet" href="{{ \App\Support\PageAsset::url('css/freelancer-workspace.css', '?v=add-work5') }}">
        <link rel="stylesheet" href="{{ \App\Support\PageAsset::url('css/project-pulse.css', '?v=assistant-icon') }}">
        <script src="{{ \App\Support\PageAsset::url('js/project-pulse.js', '?v=pulse-draft') }}" defer></script>
    @endif
    @if(auth()->check())
        <link rel="stylesheet" href="{{ \App\Support\PageAsset::url('css/workspace-loading.css') }}">
        <script src="{{ \App\Support\PageAsset::url('js/workspace-loading.js') }}" defer></script>
        @if(request()->routeIs('home','workspace.projects','admin.*','support.*'))
            <script src="{{ \App\Support\PageAsset::url('js/record-layout.js') }}" defer></script>
        @endif
    @endif
    @stack('styles')
    <link rel="stylesheet" href="{{ \App\Support\PageAsset::url('css/theme.css', '?v=site-wave-2') }}">
    <script src="{{ \App\Support\PageAsset::url('js/local-time.js', '?v=account-timezone') }}" defer></script>
    @auth
        <script defer src="{{ \App\Support\PageAsset::url('js/workspace-display.js', '?v=menu-dialog-1') }}" data-owner="{{ hash('sha256', auth()->id()) }}"></script>
    @endauth
    <script src="{{ \App\Support\PageAsset::url('js/interface.js', '?v=dialogs5') }}" defer></script>
    <script src="{{ \App\Support\PageAsset::url('js/return-position.js') }}" defer></script>
    @auth
        <script src="{{ \App\Support\PageAsset::url('js/money-inputs.js') }}" defer></script>
    @endauth
    @auth
        <script src="{{ \App\Support\PageAsset::url('js/inbox-updates.js', '?v=inbox-timeline3') }}" defer data-inbox-url="{{ route('notifications.summary') }}"></script>
    @endauth
    @if(request()->routeIs('conversations.index', 'conversations.show'))
        <script src="{{ \App\Support\PageAsset::url('js/chat-threads.js', '?v=restore1group') }}" defer></script>
    @endif
    <script src="{{ \App\Support\PageAsset::url('js/scroll-reveal.js') }}" defer></script>
    <link rel="stylesheet" href="{{ \App\Support\PageAsset::url('css/request-feedback.css', '?v=birds6') }}">
    <script src="{{ \App\Support\PageAsset::url('js/request-feedback.js') }}" defer></script>
    @if(auth()->user()?->role === 'client' && request()->routeIs('talent.index','talent.show','talent.short','conversations.show'))
        <script defer src="{{ \App\Support\PageAsset::url('js/talent-draft.js') }}"></script>
    @endif
    <link rel="stylesheet" href="{{ \App\Support\PageAsset::url('css/responsive-records.css') }}">
    <script src="{{ \App\Support\PageAsset::url('js/responsive-records.js') }}" defer></script>
</head>
@php
    $viewer = auth()->user();
    $publicPage = request()->routeIs('landing', 'preview.ramza','preview.logo', 'about', 'talent.*', 'terms', 'applications.*');
    $workspace = $viewer && !$publicPage;
@endphp
<body data-banner-group="{{ $workspace ? $viewer->role : 'public' }}" data-scroll-scope="{{ $viewer ? hash('sha256', (string) $viewer->id) : 'guest' }}" @class(['landing-page' => request()->routeIs('landing','preview.ramza','preview.logo'), 'workspace-page' => $workspace && !$freelancerShell && !View::hasSection('admin-glass'), 'admin-glass-page' => View::hasSection('admin-glass'), 'freelancer-shell-page' => $freelancerShell])>
<a class="skip-link" href="#main">Skip to content</a>
@auth
    <div class="notification-toast-region" role="status" aria-live="polite" aria-atomic="true" data-notification-toasts></div>
@endauth
@hasSection('admin-glass')
    <main class="admin-stage" id="main">
        @yield('content')
    </main>
@elseif($freelancerShell)
    <div class="freelancer-workspace-shell" data-sidebar-shell="freelancer" data-sidebar-breakpoint="820">
        @include('marketplace.partials.freelancer-sidebar')
        <div class="freelancer-workspace-body">
            @include('marketplace.partials.freelancer-topbar')
            <main class="@yield('main-class', 'container page-content') freelancer-workspace-main" id="main">
                @include('layouts.partials.feedback')
                @yield('content')
            </main>
        </div>
    </div>
    @unless(request()->routeIs('conversations.show'))
        @include('marketplace.partials.project-pulse')
    @endunless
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
        <main class="@yield('main-class', 'container page-content')" id="main">
            @include('layouts.partials.feedback')
            @yield('content')
        </main>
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
@if(!in_array($viewer?->role, ['admin','support'], true))
    <aside hidden class="consent-panel" id="analytics-consent" aria-labelledby="cookie-heading" aria-describedby="cookie-details">
        <strong id="cookie-heading" tabindex="-1">Help improve talent discovery</strong>
        <p id="cookie-details">With your permission, we measure page visits, time on pages and which profiles appear on screen. This helps us improve search and show freelancers how often their work is seen. Essential cookies keep you signed in and protect forms.</p>
        <div data-reconsider hidden>
            <strong>Keep analytics off?</strong>
            <p>Analytics are off. Your visits won’t contribute to profile insights. Search and match scores still work. You can change this in {{ auth()->check() ? 'Account settings' : 'Terms and policies' }}.</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <button type="button" class="btn btn-outline-primary" data-choice="no">Essential only</button>
            <button type="button" class="btn btn-primary" data-choice="yes">Allow analytics</button>
        </div>
    </aside>
    <script src="{{ \App\Support\PageAsset::url('js/analytics.js', '?v=events7') }}" defer data-endpoint="{{ route('analytics.store') }}"></script>
@endif
</body>
</html>
