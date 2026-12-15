@extends('layouts.app')

@section('title', 'Create an account')

@section('content')
<a class="text-link page-back" href="{{ $origin }}">&larr; Back</a>
@php($accountType = old('account_type', request('type')))
@if(!in_array($accountType, ['individual','company'], true))
<header class="page-heading"><p class="eyebrow">Join RAMZA</p><h1>How will you use RAMZA?</h1></header>
<div class="signup-grid">
    <a class="panel signup-card" href="{{ route('register', ['type' => 'individual']) }}"><span aria-hidden="true">&#9671;</span><h2>Individual client</h2><p>Hire a creative for your own project.</p></a>
    <a class="panel signup-card" href="{{ route('register', ['type' => 'company']) }}"><span aria-hidden="true">&#9638;</span><h2>Company</h2><p>Commission work on behalf of a team.</p></a>
    <a class="panel signup-card" href="{{ route('applications.create', ['kind' => 'student']) }}"><span aria-hidden="true">&#10023;</span><h2>Student freelancer</h2><p>Apply with your CV and portfolio.</p></a>
    <a class="panel signup-card" href="{{ route('applications.create', ['kind' => 'graduate']) }}"><span aria-hidden="true">&#9734;</span><h2>Graduate freelancer</h2><p>Apply with your degree and supporting work.</p></a>
</div>
<p class="auth-alternate">Already registered? <a href="{{ route('login') }}">Log in</a></p>
@else
<div class="auth-layout">
    <section class="panel auth-form">
        <a class="text-link page-back" href="{{ route('register') }}">&larr; Change account type</a>
        <p class="eyebrow mt-3">{{ $accountType === 'company' ? 'Company account' : 'Individual client' }}</p>
        <h1>Create an account</h1>
        <form class="form-grid" method="POST" action="{{ route('register') }}" data-analytics="signup">
            @csrf
            <input type="hidden" name="account_type" value="{{ $accountType }}">
            <label>Full name<input class="form-control" name="name" maxlength="255" value="{{ old('name') }}" required autocomplete="name"></label>
            <label>Email address<input class="form-control" type="email" name="email" maxlength="255" value="{{ old('email') }}" required autocomplete="email"></label>
            @include('auth.signup-code')
            <label>Password<input class="form-control" type="password" name="password" minlength="8" required autocomplete="new-password"></label>
            <label>Confirm password<input class="form-control" type="password" name="password_confirmation" minlength="8" required autocomplete="new-password"></label>
            <label>Country code<input class="form-control" name="country" value="{{ old('country') }}" placeholder="US" pattern="[A-Za-z]{2}" maxlength="2" required autocomplete="country"></label>
            @if($accountType === 'company')
                <label>Company name<input class="form-control" name="company_name" value="{{ old('company_name') }}" maxlength="150" autocomplete="organization" required></label>
            @endif
            <button type="submit" class="btn btn-primary">Create account <span aria-hidden="true">&rarr;</span></button>
        </form>
        <p class="auth-alternate">Already registered? <a href="{{ route('login') }}">Log in</a></p>
    </section>
    <div class="auth-art" aria-hidden="true"></div>
</div>
@endif
@endsection
