<div data-thread-results data-list-key="{{ hash('sha256', trim((string) request('thread_search', ''))) }}">
    @forelse($conversations->getCollection()->groupBy(fn ($chat) => $chat->counterpart(auth()->id())->id) as $group)
        @php($thread = $group->first(fn ($row) => $row->brief_id === null) ?? $group->first())
        @php($recent = $group->pluck('latestMessage')->filter()->sortByDesc('created_at')->first())
        @php($person = $thread->counterpart(auth()->id()))
        @php($unreadCount = $group->sum(fn ($chat) => (int) ($unreadByThread[$chat->id] ?? 0)))
        <div data-contact>
        <a @class(['chat-thread', 'has-unread' => $unreadCount > 0, 'awaiting-reply' => $recent && $recent->sender_id !== auth()->id()]) data-local-search="{{ $person->profileName() }}" data-pair-threads="{{ $group->pluck('id')->implode(',') }}" data-chat-thread="{{ $thread->id }}" data-preview-id="{{ $recent?->id ?? '0' }}" href="{{ route('conversations.show', [$thread, ...request()->only('thread_search', 'threads')]) }}" @if(isset($conversation) && $thread->is($conversation)) aria-current="page" @endif>
            @include('marketplace.partials.user-avatar')
            <span class="chat-thread-text"><strong>{{ $person->profileName() }}</strong><small data-thread-preview>{{ Str::limit($recent ? Str::squish($recent->body ?: 'Image attachment') : 'No messages yet', 65) }}</small></span>
            <span class="chat-thread-meta">
                @if($recent) @include('layouts.partials.local-time', ['value' => $recent->created_at, 'format' => 'short-date']) @endif
                <span class="chat-thread-count" data-thread-count @if(!$unreadCount) hidden @endif
                    aria-label="{{ $unreadCount }} unread messages">{{ $unreadCount > 99 ? '99+' : $unreadCount }}</span>
            </span>
        </a>
        </div>
    @empty
        <p data-thread-empty>No matching conversations.</p>
    @endforelse
    @if($conversations->hasMorePages())
        <div class="chat-load-control"><a class="text-link" data-thread-next href="{{ $conversations->withQueryString()->nextPageUrl() }}">Load more conversations</a></div>
    @endif
</div>
