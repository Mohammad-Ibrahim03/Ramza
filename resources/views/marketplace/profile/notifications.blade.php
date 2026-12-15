<details class="profile-notifications">
    <summary aria-label="Notifications, {{ $unread }} unread">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" aria-hidden="true">
            <path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9ZM10 20a2 2 0 0 0 4 0" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
        @if($unread)<span aria-hidden="true">{{ min($unread, 99) }}{{ $unread > 99 ? '+' : '' }}</span>@endif
    </summary>
    <div class="profile-notification-menu">
        <div class="profile-inbox-heading"><h2>Notifications</h2>
            @if($unread)<form method="POST" action="{{ route('notifications.read') }}">@csrf <button type="submit" class="profile-text-button">Mark all as read</button></form>@endif
        </div>
        <ul>
            @forelse($notifications as $notification)
                <li @class(['is-unread' => !$notification->read_at])>
                    <span class="notice-dot" aria-hidden="true"></span>
                    <a class="notice-destination" href="{{ $notification->destination() }}"><strong>{{ str($notification->type)->replace('.', ' ')->headline() }}</strong>
                        @if(is_string(data_get($notification->payload, 'title')))<small>{{ data_get($notification->payload, 'title') }}</small>@endif
                        <time datetime="{{ $notification->created_at->toIso8601String() }}">{{ $notification->created_at->diffForHumans() }}</time>
                    </a>
                </li>
            @empty
                <li>Your notifications will appear here.</li>
            @endforelse
        </ul>
    </div>
</details>
