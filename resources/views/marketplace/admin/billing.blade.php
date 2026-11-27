<form class="record-filters" method="GET" action="{{ route('admin.section', 'billing') }}">
    @include('marketplace.partials.filter-select', ['label' => 'Audience', 'field' => 'plan_audience', 'options' => ['' => 'All audiences', 'company' => 'Company', 'freelancer' => 'Freelancer']])
    <noscript><button class="btn btn-primary">Apply filters</button></noscript>
</form>
@include('marketplace.admin.catalog-cards', ['kind' => 'plan', 'entries' => $plans, 'heading' => 'Plans'])
<section class="panel section"><h2>Commission settings</h2><form class="form-grid" method="POST" action="{{ route('admin.fees.save') }}">@csrf
    <label>Client fee (basis points)<input class="form-control" name="client_fee_bps" type="number" min="0" max="10000" value="{{ $fees['client_fee_bps'] }}" required></label>
    <label>Freelancer fee (basis points)<input class="form-control" name="freelancer_fee_bps" type="number" min="0" max="10000" value="{{ $fees['freelancer_fee_bps'] }}" required></label>
    <button class="btn btn-primary">Save commission</button>
</form></section>
