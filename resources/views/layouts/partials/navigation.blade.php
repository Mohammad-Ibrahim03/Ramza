<header @class(['site-header', 'workspace-sidebar' => $workspace])>
    <nav @class(['nav-wrap', 'container' => !$workspace]) aria-label="Main navigation" data-navigation>
        <a href="{{ route('landing') }}" class="brand" aria-label="RAMZA home">@include('layouts.partials.brand-logo')</a>
        <button type="button" class="nav-toggle" aria-expanded="false" aria-controls="main-nav-links" hidden data-nav-toggle>Menu <span aria-hidden="true">&#9776;</span></button>
        <div class="nav-links" id="main-nav-links">
            @auth
                @if($viewer->role === 'support')
                    <a class="nav-link-item" href="{{ route('admin.support.index') }}">Workspace</a>
                @elseif($viewer->role === 'admin')
                    @include('layouts.partials.nav-link', ['destination' => 'admin.index', 'activeOn' => ['admin.*'], 'label' => 'Admin overview', 'icon' => '&#9671;'])
                @else
                    @include('layouts.partials.nav-link', ['destination' => 'home', 'activeOn' => ['home','projects.*','proposals.*','tickets.*'], 'label' => 'Workspace', 'icon' => '&#9671;'])
                    @include('layouts.partials.nav-link', ['destination' => 'conversations.index', 'activeOn' => ['conversations.*'], 'label' => 'Messages', 'icon' => '&#9634;'])
                    @if(auth()->user()?->canBrowseJobs())
                        @include('layouts.partials.nav-link', ['destination' => 'jobs.index', 'activeOn' => ['jobs.*'], 'label' => 'Jobs', 'icon' => '&#9638;'])
                    @endif
                    @include('layouts.partials.nav-link', ['destination' => 'subscriptions.index', 'activeOn' => ['subscriptions.*'], 'label' => 'Plans', 'icon' => '&#10023;'])
                    @if($viewer->role === 'freelancer')
                        @include('layouts.partials.nav-link', ['destination' => 'portfolio.edit', 'activeOn' => ['portfolio.*'], 'label' => 'My work', 'icon' => '&#9678;'])
                    @endif
                @endif
            @endauth
            @include('layouts.partials.nav-link', ['destination' => 'talent.index', 'activeOn' => ['talent.*'], 'label' => 'Find talent', 'icon' => '&#8981;'])
            @guest
                @include('layouts.partials.nav-link', ['destination' => 'applications.create', 'activeOn' => ['applications.*'], 'label' => 'Join as talent', 'icon' => ''])
                <a class="nav-link-item" href="{{ route('login') }}">Log in</a>
                <a class="btn btn-primary nav-cta" href="{{ route('register') }}">Create account <span aria-hidden="true">&rarr;</span></a>
            @else
                <form class="nav-signout" method="POST" action="{{ route('logout') }}">@csrf <button class="btn btn-outline-primary">Log out</button></form>
            @endguest
        </div>
    </nav>
</header>
