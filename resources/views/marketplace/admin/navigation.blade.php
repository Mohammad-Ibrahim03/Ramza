<aside class="admin-rail" id="admin-sidebar" data-sidebar-rail>
    <div class="admin-rail-menu">
        <a class="admin-brand" href="{{ route('home') }}" aria-label="RAMZA {{ auth()->user()->role }} dashboard">
            <img class="admin-brand-icon ramza-compact-icon" src="{{ asset('images/ramza-icon.png') }}" alt="" width="28" height="28">
            <span class="admin-rail-label">@include('layouts.partials.brand-logo')</span>
            <small class="admin-rail-label">Operations</small>
        </a>
        <nav class="admin-sections" aria-label="{{ ucfirst(auth()->user()->role) }} sections">
            @if(auth()->user()->role === 'support')
                @foreach(['applications' => 'Applications', 'disputes' => 'Disputes', 'reported-reviews' => 'Reported reviews'] as $key => $label)
                    <a href="{{ route('admin.operations', $key) }}" @if($section === $key) aria-current="page" @endif>
                        @include('layouts.partials.icon', ['icon' => ['applications'=>'profile','disputes'=>'shield','reported-reviews'=>'checklist'][$key]])
                        <span class="admin-rail-label">{{ $label }}</span>
                    </a>
                @endforeach
            @else
            @foreach(['overview' => ['Overview', 'overview'], 'applications' => ['Applications', 'profile'], 'disputes' => ['Disputes', 'message'], 'projects' => ['Projects', 'workspace'], 'jobs' => ['Jobs', 'briefcase'], 'moderation' => ['Moderation', 'shield'], 'reported-reviews' => ['Reported reviews', 'checklist'], 'catalog' => ['Service catalog', 'catalog'], 'billing' => ['Plans and fees', 'billing'], 'ads' => ['Landing ads', 'catalog']] as $key => [$label, $icon])
                <a href="{{ match ($key) {
                    'overview' => route('admin.index', ['days' => $days]),
                    'jobs' => route('admin.jobs.index'),
                    'ads' => route('admin.ads.index'),
                    default => route('admin.section', ['section' => $key, 'days' => $days]),
                } }}" @if($section === $key || ($key === 'jobs' && $section === 'job-detail') || ($section === 'project-detail' && $key === 'projects') || ($section === 'application-review' && $key === 'applications')) aria-current="{{ $section === $key ? 'page' : 'true' }}" @endif>
                    @include('layouts.partials.icon', ['icon' => $icon]) <span class="admin-rail-label">{{ $label }}</span>
                </a>
            @endforeach

            <a href="{{ route('admin.users.index') }}" @if($section === 'users') aria-current="page" @endif>
                @include('layouts.partials.icon', ['icon' => 'profile']) <span class="admin-rail-label">Users</span>
            </a>
            <a href="{{ route('admin.users.index', ['role'=>'support']) }}">@include('layouts.partials.icon', ['icon'=>'shield']) <span class="admin-rail-label">Support staff</span></a>
            @endif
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
