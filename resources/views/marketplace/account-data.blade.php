@extends('layouts.app')

@section('title', 'Account data')

@section('content')
<header class="panel workspace-banner"><h1>Account data</h1></header>
@include('marketplace.partials.freelancer-page-stats')
<div class="tile-grid">
    <section class="panel"><h2>Export your data</h2><p>Download a JSON copy of your account details and contributions.</p>
        <a href="{{ route('account-data.download') }}" class="btn btn-primary">Download data</a>
    </section>
    <section class="panel"><h2>Request deletion</h2>
        @if($latest)
            <p>Last requested {{ $latest->created_at->diffForHumans() }}. <span class="pill">{{ $latest->moderationDecision?->label() ?? 'Pending' }}</span></p>
            @if($latest->moderationDecision?->note)<p class="message">{{ $latest->moderationDecision->note }}</p>@endif
        @endif
        <form class="form-grid" method="POST" action="{{ route('account-data.delete') }}" data-confirm-action="Send this account deletion request?">@csrf
            <label class="choice"><input type="checkbox" name="confirmation" value="1" required> Send a deletion request for my account to the administrator.</label>
            <button class="btn btn-outline-danger">Send request</button>
        </form>
    </section>
</div>
@endsection
