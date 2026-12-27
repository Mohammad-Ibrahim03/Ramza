<header class="site-header landing-header">
    <nav class="container landing-nav" aria-label="Main navigation" data-navigation>
        <a href="{{ route('landing') }}" class="brand glass-surface landing-brand" aria-label="RAMZA home">
            @include('layouts.partials.brand-logo')
        </a>
        <button type="button" class="nav-toggle glass-surface" aria-expanded="false" aria-controls="landing-nav-links" hidden data-nav-toggle aria-label="Menu"><span class="menu-label">Menu </span><span aria-hidden="true">&#9776;</span></button>
        <div class="nav-links glass-surface landing-nav-links" id="landing-nav-links">
            @include('layouts.partials.nav-link', ['destination' => 'landing', 'activeOn' => ['landing','preview.ramza','preview.logo'], 'label' => 'Home', 'icon' => ''])
            @include('layouts.partials.nav-link', ['destination' => 'talent.index', 'activeOn' => ['talent.*'], 'label' => 'Find talent', 'icon' => ''])
            @guest
                <a class="nav-link-item" href="{{ request()->routeIs('preview.ramza','preview.logo') ? '' : route('landing') }}#craft">Disciplines</a>
                <a class="nav-link-item" href="{{ request()->routeIs('preview.ramza','preview.logo') ? '' : route('landing') }}#plans">Plans</a>
                @include('layouts.partials.nav-link', ['destination' => 'applications.create', 'activeOn' => ['applications.*'], 'label' => 'Join as talent', 'icon' => ''])
            @else
                @if($viewer->role === 'support')
                    <a class="nav-link-item" href="{{ route('admin.support.index') }}">Workspace</a>
                @elseif($viewer->role === 'admin')
                    @include('layouts.partials.nav-link', ['destination' => 'admin.index', 'activeOn' => ['admin.*'], 'label' => 'Workspace', 'icon' => ''])
                @else
                    @include('layouts.partials.nav-link', ['destination' => 'home', 'activeOn' => ['home', 'projects.*', 'proposals.*', 'support.*', 'tickets.*', 'calendar.*'], 'label' => 'Workspace', 'icon' => ''])
                    @if(auth()->user()?->canBrowseJobs())
                        @include('layouts.partials.nav-link', ['destination' => 'jobs.index', 'activeOn' => ['jobs.*'], 'label' => 'Jobs', 'icon' => ''])
                    @endif
                    @include('layouts.partials.nav-link', ['destination' => 'subscriptions.index', 'activeOn' => ['subscriptions.*'], 'label' => 'Plans', 'icon' => ''])
                @endif
            @endguest
        </div>
        <div class="landing-nav-actions">
        @guest
            @include('layouts.partials.theme-switch')
            <a class="guest-login" href="{{ route('login') }}">Log in</a>
            <a class="glass-surface landing-nav-cta" href="{{ route('register') }}">Get started <span aria-hidden="true">&nearr;</span></a>
        @else
            @if(in_array($viewer->role, ['client', 'freelancer'], true))
                @include('layouts.partials.messages-button')
            @endif
            @include('layouts.partials.notifications')
            <details class="nav-account" data-account-menu>
                <summary aria-label="Account menu" class="glass-surface">
                    @include('marketplace.partials.user-avatar', ['person' => $viewer])
                    <span>{{ $viewer->full_name }}</span>
                    <span class="nav-account-chevron" aria-hidden="true">@include('layouts.partials.icon', ['icon' => 'chevron-down'])</span>
                </summary>
                <div class="nav-account-menu">
                    @include('layouts.partials.theme-switch', ['inMenu' => true])
                    @include('layouts.partials.profile-link', ['viewer' => auth()->user()])
                    @if($viewer->role === 'freelancer')
                        <a href="{{ route('portfolio.edit') }}" @if(request()->routeIs('portfolio.edit')) aria-current="page" @endif>@include('layouts.partials.icon', ['icon' => 'workspace']) My work</a>
                    @endif
                    <form method="POST" action="{{ route('logout') }}">@csrf <button type="submit">@include('layouts.partials.icon', ['icon' => 'logout']) Log out</button></form>
                </div>
            </details>
        @endguest
        </div>
    </nav>
</header>
