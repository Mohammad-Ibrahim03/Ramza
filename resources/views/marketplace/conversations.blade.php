@extends('layouts.app')

@section('title', 'Conversations')
@section('main-class', 'container page-content operation-page')

@section('content')
<div class="chat-shell chat-shell-inbox">
    @include('marketplace.chat.thread-list')
</div>
@endsection
