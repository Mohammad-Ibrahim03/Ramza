@extends('layouts.app')

@section('title', 'Choose a new password')

@section('content')
<div class="auth-layout">
    <section class="panel auth-form">
        <p class="eyebrow">Account security</p>
        <h1>Choose a new password</h1>
        <form class="form-grid" method="POST" action="{{ route('password.update') }}">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <label>Email address<input class="form-control" type="email" name="email" value="{{ $email ?? old('email') }}" required autocomplete="email"></label>
            <label>New password<input class="form-control" type="password" name="password" required autocomplete="new-password"></label>
            <label>Confirm password<input class="form-control" type="password" name="password_confirmation" required autocomplete="new-password"></label>
            <button class="btn btn-primary">Reset password</button>
        </form>
    </section>
    <div class="auth-art" aria-hidden="true"></div>
</div>
@endsection
