@extends('layouts.app')

@section('title', 'Reset your password')

@section('content')
<div class="auth-layout">
    <section class="panel auth-form">
        <p class="eyebrow">Account security</p>
        <h1>Reset your password</h1>
        <p>Enter the email address on your account to receive a reset link.</p>
        <form class="form-grid" method="POST" action="{{ route('password.email') }}">
            @csrf
            <label>Email address<input class="form-control" type="email" name="email" value="{{ old('email') }}" required autocomplete="email"></label>
            <button class="btn btn-primary">Send reset link</button>
        </form>
        <p class="auth-alternate page-back"><a href="{{ route('login') }}">Back to log in</a></p>
    </section>
    <div class="auth-art" aria-hidden="true"></div>
</div>
@endsection
