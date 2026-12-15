@extends('layouts.app')

@section('title', 'Review membership upgrade')

@section('content')
<a class="stripe-checkout-back mb-3 d-inline-block" href="{{ route('subscriptions.index') }}">&larr; Membership</a>
<header class="panel workspace-banner"><h1>Upgrade to {{ $plan->name }}</h1></header>
@include('marketplace.partials.freelancer-page-stats')
<section class="panel">
    <h2>What you gain over {{ $currentPlan->name }}</h2>
    @include('marketplace.partials.membership-features', ['features' => $plan->upgradeBenefits($currentPlan)])
    <dl class="detail-list">
        <dt>Due today</dt>
        <dd><strong>{{ $quote['currency'] }} {{ number_format($quote['amount_due'] / 100, 2) }}</strong></dd>
        <dt>Monthly renewal</dt>
        <dd>{{ $plan->currency }} {{ number_format($quote['price_cents'] / 100, 2) }} / month</dd>
    </dl>
    <p>Stripe applies the new plan as soon as the difference is paid. It may charge your saved payment method or ask you to complete payment on the invoice.</p>
    <form method="POST" action="{{ route('subscriptions.store', $plan) }}">
        @csrf
        <input type="hidden" name="confirmation" value="1">
        <button type="submit" class="btn btn-primary">{{ $quote['amount_due'] ? 'Confirm and pay' : 'Confirm upgrade' }}</button>
    </form>
</section>
@endsection
