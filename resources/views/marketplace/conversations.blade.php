@extends('layouts.app')

@section('title', 'Conversations')
@section('main-class', 'container page-content operation-page')

@section('content')
<div class="chat-shell">
    @include('marketplace.chat.thread-list')
    <div class="chat-inbox-empty"><h1>Conversations</h1><p>Choose a conversation to read messages, proposals and invoices.</p><a class="btn btn-outline-primary" href="{{ route('talent.index') }}">Find talent</a></div>
</div>
@endsection
