@extends('layouts.app')

@section('title', 'Confirm your password')

@section('content')
<div class="auth-layout">
    <section class="panel auth-form">
        <p class="eyebrow">Account security</p>
        <h1>Confirm your password</h1>
        <p>Confirm your password to continue.</p>
        <form class="form-grid" method="POST" action="{{ route('password.confirm') }}">
            @csrf
            <label>Password<input class="form-control" type="password" name="password" required autocomplete="current-password"></label>
            <button class="btn btn-primary">Confirm password</button>
        </form>
        @if(Route::has('password.request'))<p class="auth-alternate"><a href="{{ route('password.request') }}">Forgot password?</a></p>@endif
    </section>
    <div class="auth-art" aria-hidden="true"></div>
</div>
@endsection
