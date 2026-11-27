<details class="profile-notifications nav-notifications" data-notification-menu>
    <summary aria-label="Notifications, {{ $unread }} unread">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" aria-hidden="true"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9ZM10 20a2 2 0 0 0 4 0" stroke-linecap="round" stroke-linejoin="round"/></svg>
        <span data-unread-notifications aria-hidden="true" @if(!$unread) hidden @endif>{{ min($unread, 99) }}{{ $unread > 99 ? '+' : '' }}</span>
    </summary>
    <div class="profile-notification-menu">
        <div class="profile-inbox-heading"><h2>Notifications</h2>
            <form method="POST" action="{{ route('notifications.read') }}" data-mark-notifications @if(!$unread) hidden @endif>@csrf <button type="submit" class="profile-text-button">Mark all as read</button></form>
        </div>
        <div data-live-notifications>@include('marketplace.partials.notification-list')</div>
        <a class="nav-inbox-all text-link" href="{{ route('notifications.index') }}">View all notifications &rarr;</a>
    </div>
</details>
