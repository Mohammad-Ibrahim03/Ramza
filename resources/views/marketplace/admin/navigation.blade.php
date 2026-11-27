<aside class="admin-rail">
    <a class="admin-brand" href="{{ route('admin.index') }}" aria-label="RAMZA admin dashboard">
        @include('layouts.partials.brand-logo')
        <small>Operations</small>
    </a>
    <nav class="admin-sections" aria-label="Admin sections">
        @foreach(['overview' => ['Overview', 'overview'], 'applications' => ['Applications', 'profile'], 'disputes' => ['Disputes', 'message'], 'projects' => ['Projects', 'workspace'], 'moderation' => ['Moderation', 'shield'], 'catalog' => ['Service catalog', 'catalog'], 'billing' => ['Plans and fees', 'billing'], 'ads' => ['Landing ads', 'catalog']] as $key => [$label, $icon])
            <a href="{{ match ($key) {
                'overview' => route('admin.index', ['days' => $days]),
                'ads' => route('admin.ads.index'),
                default => route('admin.section', ['section' => $key, 'days' => $days]),
            } }}" @if($section === $key || ($section === 'project-detail' && $key === 'projects')) aria-current="{{ $section === $key ? 'page' : 'true' }}" @endif>
                @include('layouts.partials.icon', ['icon' => $icon]) {{ $label }}
            </a>
        @endforeach
        <a href="{{ route('admin.section', 'marketplace-records') }}" @if($section === 'marketplace-records') aria-current="page" @endif>
            @include('layouts.partials.icon', ['icon' => 'catalog']) Marketplace records
        </a>
        <a href="{{ route('admin.users.index') }}" @if($section === 'users') aria-current="page" @endif>
            @include('layouts.partials.icon', ['icon' => 'profile']) Users
        </a>
        <a href="{{ route('admin.support.index') }}" @if(in_array($section, ['support','support-ticket'], true)) aria-current="{{ $section === 'support' ? 'page' : 'true' }}" @endif>
            @include('layouts.partials.icon', ['icon' => 'message']) Support
        </a>
        <a href="{{ route('notifications.index') }}" @if($section === 'notifications') aria-current="page" @endif>
            @include('layouts.partials.icon', ['icon' => 'bell']) Notifications
        </a>
        <a href="{{ route('account.show') }}">@include('layouts.partials.icon', ['icon' => 'settings']) Account settings</a>
    </nav>
    <a class="admin-exit page-back" href="{{ route('landing') }}">Back to home <span aria-hidden="true">&nearr;</span></a>
</aside>
