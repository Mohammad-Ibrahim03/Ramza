<ul class="notification-list">
    @forelse($notifications as $notification)
        <li id="{{ isset($archive) ? 'notification-'.$notification->id : 'nav-notification-'.$notification->id }}" @class(['is-unread' => !$notification->read_at])>
            <span class="notice-dot" aria-hidden="true"></span>
            <a class="notice-destination" href="{{ $notification->destination() }}"><strong>{{ Str::headline(str_replace('.', ' ', $notification->type)) }}</strong>
                @if(is_string(data_get($notification->payload, 'title')))<small>{{ data_get($notification->payload, 'title') }}</small>@endif
                @include('layouts.partials.local-time', ['value' => $notification->created_at])
            </a>
        </li>
    @empty
        <li>Your notifications will appear here.</li>
    @endforelse
</ul>
