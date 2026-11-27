<article class="panel"><h3>{{ $plan?->name ?? 'New plan' }}</h3>
<form class="form-grid" method="POST" action="{{ route('admin.plans.save', $plan) }}">@csrf
    <label>Code<input class="form-control" name="code" value="{{ $plan?->code }}" required></label>
    <label>Name<input class="form-control" name="name" value="{{ $plan?->name }}" required></label>
    <label>Audience<select class="form-select" name="audience">
        <option value="freelancer" @selected($plan?->audience === 'freelancer')>Freelancer</option>
        <option value="company" @selected($plan?->audience === 'company')>Company</option>
    </select></label>
    <label>Monthly price (cents)<input class="form-control" type="number" min="0" name="price_cents" value="{{ $plan?->price_cents ?? 0 }}" required></label>
    <label>Visibility boost<input class="form-control" type="number" min="0" max="10" name="boost_weight" value="{{ $plan?->boost_weight ?? 0 }}" required></label>
    <label class="choice"><input type="checkbox" name="gives_badge" value="1" @checked($plan?->gives_badge)> Includes badge</label>
    <button class="btn btn-primary">Save plan</button>
</form></article>
