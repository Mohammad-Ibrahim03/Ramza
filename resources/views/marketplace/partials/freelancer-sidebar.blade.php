<aside class="freelancer-rail" data-freelancer-rail>
    <nav class="freelancer-rail-menu" aria-label="Freelancer workspace">
        <div class="freelancer-rail-brand">
            <a href="{{ route('landing') }}" aria-label="RAMZA home">
                <img src="{{ asset('images/ramza-icon.png') }}" alt="" width="30" height="30">
                <strong class="freelancer-rail-label">RAMZA</strong>
            </a>
        </div>
        @foreach([
            ['home', 'Overview', 'overview'],
            ['workspace.projects', 'Projects', 'workspace'],
            ['calendar.index', 'Calendar', 'calendar'],
            ['portfolio.edit', 'My work', 'catalog'],
            ['jobs.index', 'Jobs', 'workspace'],
            ['subscriptions.index', 'Membership', 'billing'],
            ['support.index', 'Support', 'shield'],
        ] as [$destination, $label, $icon])
            <a href="{{ route($destination) }}" aria-label="{{ $label }}" title="{{ $label }}"
                @if(request()->routeIs($destination) || ($destination === 'workspace.projects' && request()->routeIs('projects.*', 'proposals.*')) || ($destination === 'support.index' && request()->routeIs('tickets.*'))) aria-current="page" @endif>
                @include('layouts.partials.icon', ['icon' => $icon])
                <span class="freelancer-rail-label" aria-hidden="true">{{ $label }}</span>
            </a>
        @endforeach
        <div class="freelancer-rail-bottom">
            <a href="{{ route('account.show') }}" aria-label="Account settings" title="Account settings" @if(request()->routeIs('account.show', 'account-data.*')) aria-current="page" @endif>
                @include('layouts.partials.icon', ['icon' => 'settings'])<span class="freelancer-rail-label">Account settings</span>
            </a>
            <a href="{{ route('landing') }}" aria-label="Back to home" title="Back to home"><span aria-hidden="true">&larr;</span><span class="freelancer-rail-label">Back to home</span></a>
            <button type="button" class="freelancer-rail-toggle" aria-label="Collapse workspace navigation" aria-expanded="true" data-rail-toggle hidden>
                <span aria-hidden="true">☰</span><span class="freelancer-rail-label">Collapse</span>
            </button>
        </div>
    </nav>
</aside>
