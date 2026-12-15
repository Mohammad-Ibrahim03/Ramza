<header class="freelancer-topbar">
    <div class="freelancer-topbar-heading">
        @include('layouts.partials.sidebar-toggle', ['sidebarId' => 'freelancer-sidebar'])
        <a href="{{ route('home') }}">Workspace</a>
        @unless(request()->routeIs('home'))<span aria-hidden="true">/</span><span aria-current="page">@yield('title', 'Overview')</span>@endunless
    </div>
    <div class="freelancer-topbar-actions">
        @if(request()->routeIs('conversations.show'))
            @include('marketplace.partials.project-pulse')
        @else
            @include('layouts.partials.messages-button')
        @endif
        @include('layouts.partials.notifications')
        <details class="nav-account" data-account-menu>
            <summary class="glass-surface" aria-label="Account menu">
                @include('marketplace.partials.user-avatar', ['person' => $viewer])
                <span>{{ $viewer->full_name }}</span><span class="nav-account-chevron" aria-hidden="true">@include('layouts.partials.icon', ['icon' => 'chevron-down'])</span>
            </summary>
            <div class="nav-account-menu">
                @include('layouts.partials.theme-switch', ['inMenu' => true])
                <a href="{{ \App\Support\ProfileUrl::to($viewer->id) }}">@include('layouts.partials.icon', ['icon' => 'profile']) Profile</a>
                <a href="{{ route('portfolio.edit') }}">@include('layouts.partials.icon', ['icon' => 'catalog']) My work</a>
                <form method="POST" action="{{ route('logout') }}">@csrf <button type="submit">@include('layouts.partials.icon', ['icon' => 'logout']) Log out</button></form>
            </div>
        </details>
    </div>
</header>
