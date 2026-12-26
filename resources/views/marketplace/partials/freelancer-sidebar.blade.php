<aside class="freelancer-rail" id="freelancer-sidebar" data-sidebar-rail>
    <nav class="freelancer-rail-menu" aria-label="Freelancer workspace">
        <div class="freelancer-rail-brand">
            <a href="{{ route('landing') }}" aria-label="RAMZA home">
                <img class="ramza-compact-icon" src="{{ asset('images/ramza-icon.png') }}" alt="" width="30" height="30">
                <span class="freelancer-rail-label">@include('layouts.partials.brand-logo')</span>
            </a>
        </div>
        @foreach([
            ['home', 'Overview', 'overview'],
            ['workspace.projects', 'Projects', 'workspace'],
            ['calendar.index', 'Calendar', 'calendar'],
            ['portfolio.edit', 'My work', 'catalog'],
            ['cv-lab.index', 'CV Lab', 'document'],
            ['jobs.index', 'Jobs', 'workspace'],
            ['subscriptions.index', 'Membership', 'billing'],
            ['support.index', 'Support', 'shield'],
        ] as [$destination, $label, $icon])
            <a draggable="false" data-menu-item="{{ $destination }}" href="{{ route($destination) }}" aria-label="{{ $label }}" title="{{ $label }}"
                @if(request()->routeIs($destination) || ($destination === 'portfolio.edit' && request()->routeIs('portfolio.create', 'blocks.edit')) || ($destination === 'workspace.projects' && request()->routeIs('projects.*', 'proposals.*')) || ($destination === 'support.index' && request()->routeIs('tickets.*'))) aria-current="page" @endif>
                @include('layouts.partials.icon', ['icon' => $icon])
                <span class="freelancer-rail-label" aria-hidden="true">{{ $label }}</span>
            </a>
        @endforeach
        <div class="freelancer-rail-bottom">
            <a href="{{ route('account.show') }}" aria-label="Account settings" title="Account settings" @if(request()->routeIs('account.show', 'account-data.*')) aria-current="page" @endif>
                @include('layouts.partials.icon', ['icon' => 'settings'])<span class="freelancer-rail-label">Account settings</span>
            </a>
            <a href="{{ route('landing') }}" aria-label="Back to home" title="Back to home"><span aria-hidden="true">&larr;</span><span class="freelancer-rail-label">Back to home</span></a>
        </div>
    </nav>
</aside>
