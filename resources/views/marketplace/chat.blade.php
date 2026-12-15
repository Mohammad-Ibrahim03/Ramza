@extends('layouts.app')

@section('title', 'Conversation')
@section('main-class', 'container page-content operation-page')

@section('content')
<div class="chat-shell">
    @include('marketplace.chat.thread-list')
    <section class="chat-room" aria-label="Conversation with {{ $counterpart->full_name }}">
        <header class="chat-room-header">
            <a class="chat-return text-link page-back" href="{{ route('conversations.index', request()->only('thread_search')) }}" aria-label="Back to conversations">&larr;</a>
            <a class="chat-counterpart" href="{{ $counterpart->role === 'freelancer' ? \App\Support\ProfileUrl::to($counterpart->id) : route('account.member', $counterpart) }}">
                @include('marketplace.partials.user-avatar', ['person' => $counterpart])
                <div><h1>{{ $counterpart->full_name }}</h1><p>{{ ucfirst($counterpart->role) }}</p></div>
            </a>
            @if(auth()->id() === $conversation->freelancer_id)
                <button type="button" class="btn btn-outline-primary chat-brief-trigger" data-open-dialog="chat-brief">Brief assistant</button>
            @endif
        </header>
        <div class="chat-transcript" data-chat-transcript @if($messages->onFirstPage()) data-active-thread="{{ $conversation->id }}" data-updates-url="{{ route('conversations.updates', $conversation) }}" @endif>
            @if($messages->onFirstPage() && $messages->hasMorePages())
                <div class="chat-load-control"><a class="text-link" data-older-messages href="{{ $messages->withQueryString()->nextPageUrl() }}">Load older messages</a></div>
            @elseif(!$messages->onFirstPage())
                {{ $messages->withQueryString()->links() }}
            @endif
            @php($lastDate = null)
            @forelse($messages->getCollection()->reverse() as $message)
                @php($date = $message->created_at->toDateString())
                @if($date !== $lastDate)<div class="chat-day"><time datetime="{{ $date }}">{{ $message->created_at->format('l, M j, Y') }}</time></div>@endif
                @php($lastDate = $date)
                <article data-message-id="{{ $message->id }}" data-message-date="{{ $date }}" @class(['chat-bubble', 'is-sent' => $message->sender_id === auth()->id()])>
                    @if(data_get($message->attachments, '0.kind') === 'image')
                        @php($imageUrl = route('conversations.image', [$conversation, $message]))
                        <a class="chat-image" href="{{ $imageUrl }}" target="_blank" rel="noopener"><img src="{{ $imageUrl }}" alt="Attached image" loading="lazy"></a>
                    @endif
                    @if($message->body !== '')<p class="message">{{ $message->body }}</p>@endif
                    <div class="chat-bubble-meta">@include('layouts.partials.local-time', ['value' => $message->created_at, 'format' => 'time'])
                        @if($message->sender_id === auth()->id())<span class="sent-check" role="img" aria-label="Sent" title="Sent">&#10003;</span>@endif
                    </div>
                </article>
            @empty
                <p class="chat-day" data-chat-empty>Start the conversation with a message.</p>
            @endforelse
        </div>
        <div class="chat-compose">
            <details class="chat-compose-actions">
                <summary class="btn btn-outline-primary" aria-label="Conversation actions">+</summary>
                <div>
                    @if(auth()->id() === $conversation->freelancer_id)<button type="button" data-open-dialog="chat-proposal">Create proposal</button>@endif
                    <button type="button" data-open-dialog="chat-invoices">{{ auth()->id() === $conversation->client_id ? 'Create or view invoice' : 'View invoices' }}</button>
                    @if($tipProjects->isNotEmpty())
                        <button type="button" data-open-dialog="chat-tips">{{ auth()->id() === $conversation->client_id ? 'Send or view a tip' : 'View tips' }}</button>
                    @endif
                </div>
            </details>
            <form method="POST" enctype="multipart/form-data" action="{{ route('conversations.message', $conversation) }}" data-analytics="message" data-chat-send data-chat-peer="{{ $counterpart->id }}">@csrf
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
</div>
@include('marketplace.chat.actions')
@if(auth()->id() === $conversation->freelancer_id)
    @include('marketplace.chat.brief')
@endif
<script src="{{ asset('js/chat.js') }}?v=draft-rows" defer></script>
@endsection
