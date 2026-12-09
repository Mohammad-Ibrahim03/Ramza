@extends('layouts.app')

@section('title', 'Membership plans')

@section('content')
<header class="page-heading"><p class="eyebrow">Membership</p><h1>Membership plans</h1>
    <p>Paid plans use Stripe Sandbox.</p>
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
