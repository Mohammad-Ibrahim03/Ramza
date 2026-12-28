@extends('layouts.app')

@section('title', 'Membership plans')

@section('content')
<header class="page-heading"><p class="eyebrow">Membership</p><h1>Membership plans</h1>
    @if(auth()->user()->role === 'client')
        <p>Finding talent and seeing match percentages are always free. Pay only for hiring tools.</p>
        <a class="text-link" href="{{ route('talent.index') }}">Find talent for free &nearr;</a>
    @else
        <p>Start free. Upgrade for CV Lab, AI proposals and more visibility.</p>
    @endif
    <small>Test mode · Use a test card for paid plans.</small>
    @if($subscription)
        <p>{{ $currentPlan?->name ?? 'Membership' }} · {{ $stripe && !$stripe->cancel_at_period_end ? 'Next renewal' : 'Access through' }}
            @include('layouts.partials.local-time', ['value' => $subscription->current_period_end, 'format' => 'date'])</p>
    @endif
    @if($subscription && str_starts_with($subscription->provider_ref ?? '', 'sub_'))
        @if($subscription->cancel_at_period_end)
            <p>Renewal is off. Your plan stays active until the date above.</p>
        @else
            <form method="POST" action="{{ route('subscriptions.cancel') }}" data-confirm-action="Stop automatic renewal? Your plan stays active until the paid period ends.">
                @csrf @method('DELETE')
                <input type="hidden" name="confirmation" value="1">
                <button class="btn btn-outline-primary">Cancel renewal</button>
            </form>
        @endif
    @endif
</header>
@include('marketplace.partials.freelancer-page-stats')
<div class="membership-grid">@forelse($plans as $plan)
    @include('marketplace.partials.membership-card')
@empty <p>No plans available.</p> @endforelse</div>
{{ $plans->links() }}
@endsection
