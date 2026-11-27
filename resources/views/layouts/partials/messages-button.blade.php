<a class="nav-message-button glass-surface" href="{{ route('conversations.index') }}" data-message-shortcut
    aria-label="Messages, {{ $unreadChats }} unread conversations">
    @include('layouts.partials.icon', ['icon' => 'message'])
    <span class="nav-message-count" data-unread-conversations aria-hidden="true" @if(!$unreadChats) hidden @endif>{{ $unreadChats > 99 ? '99+' : $unreadChats }}</span>
</a>
