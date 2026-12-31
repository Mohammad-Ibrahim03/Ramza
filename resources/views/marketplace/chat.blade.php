@extends('layouts.app')

@section('title', 'Conversation')
@section('main-class', 'container page-content operation-page')

@section('content')
<div class="chat-layout">
<div class="chat-shell">
    @include('marketplace.chat.thread-list')
    <section class="chat-room" aria-label="Conversation with {{ $counterpart->profileName() }}">
        <header class="chat-room-header">
            <a class="chat-return text-link page-back" href="{{ route('conversations.index', request()->only('thread_search')) }}" aria-label="Back to conversations">&larr;</a>
            <a class="chat-counterpart" href="{{ $counterpart->role === 'freelancer' ? \App\Support\ProfileUrl::to($counterpart->id) : route('account.member', $counterpart) }}">
                @include('marketplace.partials.user-avatar', ['person' => $counterpart])
                <div><h1>{{ $counterpart->profileName() }}</h1><p>{{ ($counterpart->role === 'client' && $counterpart->clientProfile?->company_name) ? 'Company' : ucfirst($counterpart->role) }}</p></div>
            </a>
            @if(auth()->id() === $conversation->freelancer_id)
                <button type="button" class="btn btn-outline-primary chat-brief-trigger" data-open-dialog="chat-brief">Brief assistant</button>
            @endif
            <button type="button" class="chat-tools-toggle" aria-label="Conversation actions" title="Conversation actions" aria-controls="chat-tools" aria-expanded="false">
                <svg aria-hidden="true" width="25" height="25" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><circle cx="12" cy="12" r="9.5"/><path d="M12 7.5v5.3M12 16.4v.1"/></svg>
            </button>
        </header>
        @if($startAfter !== null)
            <form hidden data-project-start data-after="{{ $startAfter }}" method="post" action="{{ route('conversations.start-request', $conversation) }}">
                @csrf
                <input type="hidden" name="message_id">
                <button class="btn btn-sm btn-outline-primary" type="submit">Start project from here</button>
            </form>
        @endif
        <div class="chat-transcript" data-chat-transcript @if(!$historical && $messages->onFirstPage()) data-active-thread="{{ $conversation->id }}" data-updates-url="{{ route('conversations.updates', $conversation) }}" @endif>
            @if($historical)
                <nav class="actions" aria-label="Message history">
                    @if($older)<a class="text-link" href="{{ request()->fullUrlWithQuery(['message' => $older]) }}">Older messages</a>@endif
                    <a class="text-link" href="{{ request()->fullUrlWithQuery(['message' => $newer]) }}">Newer messages</a>
                    <a class="text-link" href="{{ route('conversations.show', $conversation) }}">Jump to latest messages</a>
                </nav>
            @elseif($messages->onFirstPage() && $messages->hasMorePages())
                <div class="chat-load-control"><a class="text-link" data-older-messages href="{{ $messages->withQueryString()->nextPageUrl() }}">Load older messages</a></div>
            @elseif(!$messages->onFirstPage())
                <a class="text-link" href="{{ route('conversations.show', $conversation) }}">Jump to latest messages</a>
                {{ $messages->appends(request()->except('message'))->links() }}
            @endif
            @php($lastDate = null)
            @forelse($messages->getCollection()->reverse() as $message)
                @php($date = $message->created_at->toDateString())
                @if($date !== $lastDate)<div class="chat-day"><time datetime="{{ $date }}">{{ $message->created_at->format('l, M j, Y') }}</time></div>@endif
                @php($lastDate = $date)
                @php($startable = $startAfter !== null && $message->sender_id === $conversation->client_id && $message->id > $startAfter && in_array($message->brief_scope, ['new', 'general', null], true))
                <article @if($startable) data-startable @endif data-message-id="{{ $message->id }}" data-time="{{ $message->created_at->timestamp }}" data-message-date="{{ $date }}" @class(['chat-bubble', 'is-sent' => $message->sender_id === auth()->id()])>
                    @if(data_get($message->attachments, '0.kind') === 'image')
                        @php($imageUrl = route('conversations.image', [$message->conversation_id, $message]))
                        <a class="chat-image" href="{{ $imageUrl }}" target="_blank" rel="noopener"><img src="{{ $imageUrl }}" alt="Attached image" loading="lazy"></a>
                    @endif
                    @if($message->body !== '')<p class="message">{{ $message->body }}</p>@endif
                    <div class="chat-bubble-meta">@include('layouts.partials.local-time', ['value' => $message->created_at, 'format' => 'time'])
                        @if($startable)
                            <button type="button" class="chat-project-menu" aria-expanded="false" aria-label="Start project from here" title="Start project from here">•••</button>
                        @endif
                        @if($message->sender_id === auth()->id())<span class="sent-check" role="img" aria-label="Sent" title="Sent">&#10003;</span>@endif
                    </div>
                </article>
            @empty
                <p class="chat-day" data-chat-empty>Start the conversation with a message.</p>
            @endforelse
        </div>
        <div class="chat-compose">
            <form id="thread-send" method="POST" enctype="multipart/form-data" action="{{ route('conversations.message', $conversation) }}" data-analytics="message" data-chat-send data-chat-peer="{{ $counterpart->id }}">@csrf
                <label class="chat-attach btn btn-outline-primary" aria-label="Attach an image" title="Attach an image (JPG, PNG or WebP, up to 2 MB)">
                    <input type="file" name="image" accept="image/jpeg,image/png,image/webp" class="visually-hidden" aria-label="Attach an image">
                    @include('layouts.partials.icon', ['icon' => 'camera'])
                </label>
                <label class="visually-hidden" for="chat-message">Message</label><textarea id="chat-message" class="form-control" name="body" placeholder="Write a message" rows="1" maxlength="5000">{{ old('body') }}</textarea><button class="btn btn-primary">Send <span aria-hidden="true">&nearr;</span></button>
                <div class="chat-attachment-preview" data-chat-image-preview hidden><img alt="Selected image"><button type="button" class="btn btn-outline-primary" data-remove-chat-image>Remove image</button></div>
            </form>
        </div>
        <p class="chat-send-feedback" data-chat-feedback role="status" hidden></p>
    </section>
    @include('marketplace.chat.actions')
</div>
</div>
@if(auth()->id() === $conversation->freelancer_id)
    @include('marketplace.chat.brief')
@endif
<script src="{{ \App\Support\PageAsset::url('js/chat.js', '?v=timeline5') }}" defer></script>
@endsection
