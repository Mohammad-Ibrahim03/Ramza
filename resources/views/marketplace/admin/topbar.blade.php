<header class="admin-topbar">
    <div class="admin-heading">
        <p class="eyebrow">Marketplace operations</p>
        <h1>{{ $section === 'project-detail' ? ($project->proposal?->displayTitle() ?? 'Project details') : (['overview' => 'Admin dashboard', 'catalog' => 'Service catalog', 'billing' => 'Plans and fees', 'ads' => 'Landing ads'][$section] ?? Str::headline($section)) }}</h1>
    </div>
    <nav class="admin-tools" aria-label="Account tools">
        @include('layouts.partials.notifications')
        <details class="nav-account" data-account-menu>
            <summary aria-label="Account menu">@include('marketplace.partials.user-avatar', ['person' => auth()->user()])<span>{{ auth()->user()->full_name }}</span><span aria-hidden="true">&#8964;</span></summary>
            <div class="nav-account-menu">
                <form method="POST" action="{{ route('logout') }}">@csrf <button type="submit">@include('layouts.partials.icon', ['icon' => 'logout']) Log out</button></form>
            </div>
        </details>
    </nav>
</header>
