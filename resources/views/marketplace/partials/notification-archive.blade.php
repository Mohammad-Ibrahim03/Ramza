<header class="section-head notice-archive-heading">
    <div>
        @if($embedded ?? false)<h2>Notification history</h2>@else<h1>Notifications</h1>@endif
        <span class="pill">{{ $unread }} unread</span>
    </div>
    @if($unread)<form method="POST" action="{{ route('notifications.read') }}">@csrf <button class="btn btn-outline-primary">Mark all as read</button></form>@endif
</header>
@include('marketplace.partials.freelancer-page-stats')
<section class="panel inbox-archive" aria-label="Notification history">
    <div class="notice-archive-filters">
        <nav class="notice-filter-tabs" aria-label="Read status">
            @foreach(['' => 'All', 'unread' => 'Unread', 'read' => 'Read'] as $key => $label)
                <a href="{{ route('notifications.index', array_filter(['read_status' => $key, 'category' => $category])) }}"
                    @if(($filter ?? '') === $key) aria-current="true" @endif>{{ $label }}</a>
            @endforeach
        </nav>
        <form class="record-filters" method="GET" action="{{ route('notifications.index') }}">
            @if($filter)<input type="hidden" name="read_status" value="{{ $filter }}">@endif
            @include('marketplace.partials.filter-select', ['label' => 'Category', 'field' => 'category', 'options' => ['' => 'All categories', ...$categories]])
            <noscript><button class="btn btn-primary">Apply filter</button></noscript>
        </form>
    </div>
    @php($zone = \App\Support\LocalTime::zone(request()))
    @forelse($notifications->getCollection()->groupBy(fn ($notice) => $notice->created_at?->copy()->setTimezone($zone)->toDateString() ?? '') as $date => $group)
        <section class="notice-date-group">
            <h3>{{ $date ? ($date === now($zone)->toDateString() ? 'Today' : \Illuminate\Support\Carbon::parse($date, $zone)->format('M j, Y')) : 'Undated' }}</h3>
            <ul class="notice-archive-list">
                @foreach($group as $notification)
                    @php($type = Str::before($notification->type, '.'))
                    <li id="notification-{{ $notification->id }}" @class(['notice-unread' => !$notification->read_at])>
                        <a href="{{ $notification->destination() }}">
                            <span class="notice-archive-icon">@include('layouts.partials.icon', ['icon' => match ($type) {
                                'message' => 'message', 'project', 'proposal' => 'workspace', 'support', 'privacy', 'review' => 'shield', default => 'bell',
                            }])</span>
                            <span class="notice-archive-copy"><strong>{{ Str::headline(str_replace('.', ' ', $notification->type)) }}</strong>
                                @if(is_string(data_get($notification->payload, 'title')))<small>{{ data_get($notification->payload, 'title') }}</small>@endif
                            </span>
                            <span class="notice-archive-meta">@include('layouts.partials.local-time', ['value' => $notification->created_at])
                                @unless($notification->read_at)<span class="notice-archive-new" aria-label="Unread"></span>@endunless
                            </span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>
    @empty
        <p class="notice-archive-empty">No notifications match this view.</p>
    @endforelse
    {{ $notifications->links() }}
</section>
