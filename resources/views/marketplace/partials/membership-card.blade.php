@php
    $company = $plan->audience === 'company';
    $isCurrent = isset($subscription) && $subscription->plan_id === $plan->id && $subscription->status === 'active' && $subscription->current_period_end->isFuture();
    $canActivate = request()->routeIs('subscriptions.index');
    $hasStripe = isset($stripe);
    $upgrade = $hasStripe && isset($currentPlan) && $plan->price_cents > $currentPlan->price_cents;
    $gains = $canActivate ? $plan->upgradeBenefits($currentPlan ?? null) : [];
    $benefits = $plan->features['benefits'] ?? ($company
        ? ['Publish jobs and manage applications']
        : ['Showcase your work on a public portfolio']);
@endphp
<article @class(['panel membership-card', 'membership-team' => $company, 'membership-premium' => in_array($plan->code, ['freelancer-pro', 'company-agency'], true)])>
    <div class="membership-top"><span class="membership-symbol" aria-hidden="true">{{ $company ? '✳' : '✦' }}</span><span class="pill">{{ $company ? 'For teams' : 'For freelancers' }}</span></div>
    @if($canActivate)<h2>{{ $plan->name }}</h2>@else<h4>{{ $plan->name }}</h4>@endif
    <p class="membership-price"><strong>{{ $plan->currency === 'USD' ? '$' : '' }}{{ number_format($plan->price_cents / 100, $plan->price_cents % 100 === 0 ? 0 : 2) }}</strong> {{ $plan->currency }} / month</p>
    @if($gains)
        <strong>What you gain over {{ $currentPlan->name }}</strong>
        <small>+{{ $plan->currency }} {{ number_format(($plan->price_cents - $currentPlan->price_cents) / 100, 2) }} / month</small>
    @elseif(!empty($plan->features['headline']))
        <strong>{{ $plan->features['headline'] }}</strong>
    @endif
    @include('marketplace.partials.membership-features', ['features' => $gains ?: $benefits])
    <div class="membership-actions">
        @if($canActivate)
            <form method="POST" action="{{ route($upgrade ? 'subscriptions.quote' : 'subscriptions.store', $plan) }}">
                @csrf
                <button class="btn btn-primary" @disabled($isCurrent || ($hasStripe && (!$upgrade || $stripe->cancel_at_period_end)))>{{ $isCurrent ? 'Current plan' : ($upgrade ? 'Review upgrade' : ($hasStripe ? 'After expiry' : ($plan->price_cents > 0 ? 'Continue to payment' : 'Activate free plan'))) }}</button>
            </form>
        @elseif(auth()->guest())
            <a class="btn btn-primary" href="{{ $company ? route('register', ['type' => 'company']) : route('applications.create') }}">Get started <span aria-hidden="true">&nearr;</span></a>
        @elseif(in_array(auth()->user()->role, ['client','freelancer'], true))
            <a class="btn btn-primary" href="{{ route('subscriptions.index') }}">View available plans <span aria-hidden="true">&nearr;</span></a>
        @endif
        <a class="text-link" href="{{ route('terms') }}" data-terms-open>Terms</a>
    </div>
</article>
