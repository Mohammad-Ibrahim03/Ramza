<header class="admin-topbar">
    <div class="admin-heading-group">
        @include('layouts.partials.sidebar-toggle', ['sidebarId' => 'admin-sidebar'])
        <div class="admin-heading">
            <p class="eyebrow">Marketplace operations</p>
            @if(in_array($section, ['project-detail','support-ticket']))
                <strong>{{ $section === 'project-detail' ? 'Project workspace' : 'Disputes' }}</strong>
            @else
            <h1>{{ (['overview' => 'Admin dashboard', 'job-detail' => 'Job opening', 'catalog' => 'Service catalog', 'billing' => 'Plans and fees', 'ads' => 'Landing ads', 'application-review' => 'Review application'][$section] ?? Str::headline($section)) }}</h1>
            @endif
        </div>
    </div>
    <nav class="admin-tools" aria-label="Account tools">
        @include('layouts.partials.notifications')
        <details class="nav-account" data-account-menu>
            <summary aria-label="Account menu">@include('marketplace.partials.user-avatar', ['person' => auth()->user()])<span>{{ auth()->user()->full_name }}</span><span class="nav-account-chevron" aria-hidden="true">@include('layouts.partials.icon', ['icon' => 'chevron-down'])</span></summary>
            <div class="nav-account-menu">
                @include('layouts.partials.theme-switch', ['inMenu' => true])
                @include('layouts.partials.profile-link', ['viewer' => auth()->user()])
                <form method="POST" action="{{ route('logout') }}">@csrf <button type="submit">@include('layouts.partials.icon', ['icon' => 'logout']) Log out</button></form>
            </div>
        </details>
    </nav>
</header>
