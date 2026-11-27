@extends('layouts.app')

@section('title', 'Log in')

@section('content')
<div class="auth-layout login-frame">
    <section class="panel auth-form">
        <a class="text-link page-back" href="{{ $origin }}">&larr; Back</a>
        <p class="eyebrow">Your RAMZA account</p>
        <h1>Log in</h1>
        <form class="form-grid" method="POST" action="{{ route('login') }}">
            @csrf
            <label>Email address<input type="email" class="form-control" name="email" value="{{ old('email') }}" required autocomplete="email"></label>
            <label>Password<input type="password" class="form-control" name="password" required autocomplete="current-password"></label>
            <div class="auth-options"><label class="choice"><input type="checkbox" name="remember" @checked(old('remember'))> Remember me</label>
                @if(Route::has('password.request'))<a href="{{ route('password.request') }}">Forgot password?</a>@endif
            </div>
            <button type="submit" class="btn btn-primary">Log in <span aria-hidden="true">&rarr;</span></button>
        </form>
        <p class="auth-alternate">New here? <a href="{{ route('register') }}">Create an account</a></p>
    </section>
    <div class="auth-art" aria-hidden="true"></div>
</div>
@endsection
