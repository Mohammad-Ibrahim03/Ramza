@php
    $retry = $errors->any() && old('plan_editor') === $editorId;
    $value = fn ($key, $default) => $retry ? old($key) : $default;
    $features = $plan?->features ?? [];
@endphp
<article class="panel"><h3>{{ $plan?->name ?? 'New plan' }}</h3>
<form class="form-grid plan-settings" method="POST" action="{{ route('admin.plans.save', $plan) }}">@csrf
    <input type="hidden" name="plan_editor" value="{{ $editorId }}">
    <input type="hidden" name="edit_features" value="1">
    @if($retry)
        @foreach($errors->all() as $error)<p role="alert">{{ $error }}</p>@endforeach
    @endif
    <div class="form-grid" data-stage="0">
    <label>Code<input class="form-control" name="code" maxlength="40" value="{{ $value('code', $plan?->code) }}" @readonly($plan) required></label>
    <label>Name<input class="form-control" name="name" maxlength="100" value="{{ $value('name', $plan?->name) }}" required></label>
    <label>Audience<select class="form-select" name="audience">
        @foreach(['freelancer','company'] as $role)
            @if(!$plan || $role === $plan->audience)<option value="{{ $role }}" @selected($value('audience', $plan?->audience) === $role)>{{ ucfirst($role) }}</option>@endif
        @endforeach
    </select></label>
    <label>Monthly price (USD cents)<input class="form-control" type="number" min="0" max="1000000" name="price_cents" value="{{ $value('price_cents', $plan?->price_cents ?? 0) }}" required><output class="money-input-preview" data-money-placeholder></output></label>
    <label>Headline<input class="form-control" name="headline" maxlength="150" value="{{ $value('headline', $features['headline'] ?? '') }}"></label>
    </div>
    <div class="form-grid" data-stage="1">
    <h4>Subscriber access</h4>
    <small>Changes apply to existing subscribers on their next request. Prices are locked while subscribers remain.</small>
    <div class="form-grid freelancer-settings">
        <label>Visibility boost<input class="form-control" type="number" min="0" max="10" name="boost_weight" value="{{ $value('boost_weight', $plan?->boost_weight ?? 0) }}" required></label>
        <label class="choice"><input type="checkbox" name="gives_badge" value="1" @checked($value('gives_badge', $plan?->gives_badge))> Badge for verified profiles</label>
        <label>AI briefs per day (0 disables)<input class="form-control" type="number" min="0" max="1000" name="brief_daily" value="{{ $value('brief_daily', $plan?->briefLimit() ?? 0) }}"></label>
        @foreach(['cv_lab'=>'CV Lab', 'visibility_insights'=>'Profile insights', 'pulse_ai'=>'Project Pulse AI'] as $key=>$label)
            <label class="choice"><input type="checkbox" name="{{ $key }}" value="1" @checked($value($key, $plan?->enables($key)))> {{ $label }}</label>
        @endforeach
    </div>
    <div class="form-grid company-settings">
        <label>Active job limit (0 blocks new jobs)<input class="form-control" type="number" min="0" max="10000" name="job_limit" value="{{ $value('job_limit', $features['job_limit'] ?? 1) }}"></label>
        @foreach(['delivery_ai'=>'AI delivery review','compare_applicants'=>'AI applicant comparison'] as $key=>$label)
            <label class="choice"><input type="checkbox" name="{{ $key }}" value="1" @checked($value($key, $plan?->enables($key)))> {{ $label }}</label>
        @endforeach
    </div>
    <label>Additional benefits, one per line<textarea class="form-control" name="benefits" rows="3" maxlength="900">{{ $value('benefits', implode("\n", $features['extras'] ?? [])) }}</textarea></label>
    <small>Access benefits are listed automatically. Additional text is display only.</small>
    </div>
    <button class="btn btn-primary" data-finish>Save plan</button>
</form></article>
