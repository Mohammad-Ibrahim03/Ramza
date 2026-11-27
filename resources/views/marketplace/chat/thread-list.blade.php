<aside class="chat-thread-list" aria-label="Your conversations">
    <h2>Messages</h2>
    <form class="chat-thread-search" method="GET" action="{{ isset($conversation) ? route('conversations.show', $conversation) : route('conversations.index') }}">
        <label class="visually-hidden" for="thread-search">Search conversations</label>
        <input id="thread-search" type="search" class="form-control" name="thread_search" value="{{ request('thread_search') }}" placeholder="Search by name" maxlength="100">
        <noscript><button class="btn btn-outline-primary">Search</button></noscript>
    </form>
    @forelse($conversations as $thread)
        @php($person = $thread->counterpart(auth()->id()))
        @php($unreadCount = (int) ($unreadByThread[$thread->id] ?? 0))
        <a @class(['chat-thread', 'has-unread' => $unreadCount > 0, 'awaiting-reply' => $thread->latestMessage && $thread->latestMessage->sender_id !== auth()->id()]) data-chat-thread="{{ $thread->id }}" href="{{ route('conversations.show', [$thread, ...request()->only('thread_search', 'threads')]) }}" @if(isset($conversation) && $thread->is($conversation)) aria-current="page" @endif>
            @include('marketplace.partials.user-avatar')
            <span class="chat-thread-text"><strong>{{ $person->full_name }}</strong><small>{{ Str::limit($thread->latestMessage?->body ?: ($thread->latestMessage ? 'Image attachment' : 'No messages yet'), 65) }}</small></span>
            <span class="chat-thread-meta">
                @if($thread->latestMessage) @include('layouts.partials.local-time', ['value' => $thread->latestMessage->created_at, 'format' => 'short-date']) @endif
                <span class="chat-thread-count" data-thread-count @if(!$unreadCount) hidden @endif
                    aria-label="{{ $unreadCount }} unread messages">{{ $unreadCount > 99 ? '99+' : $unreadCount }}</span>
            </span>
        </a>
    @empty
        <p>No matching conversations.</p>
    @endforelse
    {{ $conversations->withQueryString()->links() }}
</aside>
