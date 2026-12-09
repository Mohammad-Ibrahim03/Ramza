<aside class="chat-thread-list" data-thread-list @if($conversations->onFirstPage()) data-sort-threads @endif aria-label="Your conversations">
    <h2>Messages</h2>
    <form class="chat-thread-search" method="GET" action="{{ isset($conversation) ? route('conversations.show', $conversation) : route('conversations.index') }}">
        <label class="visually-hidden" for="thread-search">Search conversations</label>
        <input id="thread-search" type="search" class="form-control" name="thread_search" value="{{ request('thread_search') }}" placeholder="Search by name" maxlength="100">
        <noscript><button class="btn btn-outline-primary">Search</button></noscript>
    </form>
    <p class="chat-load-status" data-thread-status role="status" hidden></p>
    @include('marketplace.chat.thread-results')
</aside>
