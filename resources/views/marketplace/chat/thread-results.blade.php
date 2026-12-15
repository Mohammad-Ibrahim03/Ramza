<div data-thread-results data-list-key="{{ hash('sha256', trim((string) request('thread_search', ''))) }}">
    @forelse($conversations as $thread)
        @php($person = $thread->counterpart(auth()->id()))
        @php($unreadCount = (int) ($unreadByThread[$thread->id] ?? 0))
        <a @class(['chat-thread', 'has-unread' => $unreadCount > 0, 'awaiting-reply' => $thread->latestMessage && $thread->latestMessage->sender_id !== auth()->id()]) data-local-search="{{ $person->full_name }}" data-chat-thread="{{ $thread->id }}" data-preview-id="{{ $thread->latestMessage?->id ?? '0' }}" href="{{ route('conversations.show', [$thread, ...request()->only('thread_search', 'threads')]) }}" @if(isset($conversation) && $thread->is($conversation)) aria-current="page" @endif>
            @include('marketplace.partials.user-avatar')
            <span class="chat-thread-text"><strong>{{ $person->full_name }}</strong><small data-thread-preview>{{ Str::limit($thread->latestMessage ? Str::squish($thread->latestMessage->body ?: 'Image attachment') : 'No messages yet', 65) }}</small></span>
            <span class="chat-thread-meta">
                @if($thread->latestMessage) @include('layouts.partials.local-time', ['value' => $thread->latestMessage->created_at, 'format' => 'short-date']) @endif
                <span class="chat-thread-count" data-thread-count @if(!$unreadCount) hidden @endif
                    aria-label="{{ $unreadCount }} unread messages">{{ $unreadCount > 99 ? '99+' : $unreadCount }}</span>
            </span>
        </a>
    @empty
        <p data-thread-empty>No matching conversations.</p>
    @endforelse
    @if($conversations->hasMorePages())
        <div class="chat-load-control"><a class="text-link" data-thread-next href="{{ $conversations->withQueryString()->nextPageUrl() }}">Load more conversations</a></div>
    @endif
</div>
