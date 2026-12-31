@extends('layouts.app')

@section('title', 'Checkout')

@push('styles')
    <link rel="stylesheet" href="{{ \App\Support\PageAsset::url('css/stripe-checkout.css', '?v=payment-summary') }}">
    <script src="https://js.stripe.com/clover/stripe.js" defer></script>
    <script src="{{ \App\Support\PageAsset::url('js/stripe-checkout.js', '?v=progress2') }}" defer></script>
@endpush

@section('content')
<a class="stripe-checkout-back" href="{{ $back }}">&larr; Back</a>
<div class="stripe-checkout" data-stripe-checkout data-key="{{ $publishableKey }}"
    data-secret="{{ $session->client_secret }}" data-return="{{ route('stripe.return', ['session_id' => $session->id]) }}">
    <section class="panel stripe-checkout-summary">
        <p class="eyebrow">Test mode · Use a test card</p>
        <h1>Checkout</h1>
        <dl class="stripe-order">
            <div><dt>{{ $attempt->kind === 'subscription' ? 'Membership' : 'Project payment' }}</dt><dd>{{ $attempt->label }}</dd></div>
            <div class="stripe-order-total"><dt>Due today</dt><dd><strong data-stripe-total>{{ $attempt->currency }} {{ number_format($attempt->amount_cents / 100, 2) }}</strong></dd></div>
        </dl>
        @if($attempt->kind === 'subscription')
            <p class="text-muted">Renews at {{ $attempt->currency }} {{ number_format($attempt->amount_cents / 100, 2) }} per month. Manage renewal in Membership.</p>
        @endif
    </section>
    <section class="panel stripe-checkout-card">
        <h2>Card details</h2>
        <form class="form-grid" data-stripe-form>
            <div data-stripe-element></div>
            <p data-stripe-status role="status" aria-live="polite">Loading the payment form…</p>
            <button type="submit" class="btn btn-primary" disabled>
                {{ $attempt->kind === 'subscription' ? 'Start subscription' : 'Pay now' }}
            </button>
        </form>
    </section>
</div>
@endsection
