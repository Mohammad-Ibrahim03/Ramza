@extends('layouts.app')

@section('title', 'Application status')

@section('content')
<h1>Application status</h1>
<section class="panel"><h2>{{ ucfirst($application->kind) }} application</h2>
    <p>Status <span class="pill">{{ ucfirst($application->status) }}</span></p>
    @if($application->status === 'pending')
        <p>Review deadline @include('layouts.partials.local-time', ['value' => $application->due_at])</p>
    @endif
    @if($application->barred_until)<p>You may reapply on <strong>@include('layouts.partials.local-time', ['value' => $application->barred_until])</strong>.</p><p>{{ $application->reject_reason }}</p>@endif
    @if($application->status === 'approved')
        <p>Use the password setup link from your email to choose a password. If the link expired, request a new one using the same email address you applied with.</p>
        <div class="actions"><a class="btn btn-primary" href="{{ route('password.request') }}">Request a new password link</a><a class="btn btn-outline-primary" href="{{ route('login') }}">Log in</a></div>
    @endif
    <p>Save this private link to check back.</p>
</section>
@endsection
