<aside class="admin-rail" id="admin-sidebar" data-sidebar-rail>
    <div class="admin-rail-menu">
        <a class="admin-brand" href="{{ route('admin.index') }}" aria-label="RAMZA admin dashboard">
            <img class="admin-brand-icon ramza-compact-icon" src="{{ asset('images/ramza-icon.png') }}" alt="" width="28" height="28">
            <span class="admin-rail-label">@include('layouts.partials.brand-logo')</span>
            <small class="admin-rail-label">Operations</small>
        </a>
        <nav class="admin-sections" aria-label="Admin sections">
            @foreach(['overview' => ['Overview', 'overview'], 'applications' => ['Applications', 'profile'], 'disputes' => ['Disputes', 'message'], 'projects' => ['Projects', 'workspace'], 'moderation' => ['Moderation', 'shield'], 'reported-reviews' => ['Reported reviews', 'checklist'], 'catalog' => ['Service catalog', 'catalog'], 'billing' => ['Plans and fees', 'billing'], 'ads' => ['Landing ads', 'catalog']] as $key => [$label, $icon])
                <a href="{{ match ($key) {
                    'overview' => route('admin.index', ['days' => $days]),
                    'ads' => route('admin.ads.index'),
                    default => route('admin.section', ['section' => $key, 'days' => $days]),
                } }}" @if($section === $key || ($section === 'project-detail' && $key === 'projects') || ($section === 'application-review' && $key === 'applications')) aria-current="{{ $section === $key ? 'page' : 'true' }}" @endif>
                    @include('layouts.partials.icon', ['icon' => $icon]) <span class="admin-rail-label">{{ $label }}</span>
                </a>
            @endforeach

            <a href="{{ route('admin.users.index') }}" @if($section === 'users') aria-current="page" @endif>
                @include('layouts.partials.icon', ['icon' => 'profile']) <span class="admin-rail-label">Users</span>
            </a>
            <a href="{{ route('admin.support.index') }}" @if(in_array($section, ['support','support-ticket'], true)) aria-current="{{ $section === 'support' ? 'page' : 'true' }}" @endif>
                @include('layouts.partials.icon', ['icon' => 'message']) <span class="admin-rail-label">Support</span>
            </a>
            <a href="{{ route('notifications.index') }}" @if($section === 'notifications') aria-current="page" @endif>
                @include('layouts.partials.icon', ['icon' => 'bell']) <span class="admin-rail-label">Notifications</span>
            </a>
            <a href="{{ route('account.show') }}">@include('layouts.partials.icon', ['icon' => 'settings']) <span class="admin-rail-label">Account settings</span></a>
        </nav>
        <a class="admin-exit" href="{{ route('landing') }}">@include('layouts.partials.icon', ['icon' => 'open']) <span class="admin-rail-label">Back to home</span></a>
    </div>
</aside>
