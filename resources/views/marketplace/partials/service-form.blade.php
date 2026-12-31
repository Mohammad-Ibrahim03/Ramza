<article class="panel"><h3>{{ $service?->name ?? 'New service' }}</h3>
<form class="form-grid" method="POST" action="{{ route('admin.services.save', $service) }}">@csrf
    <input type="hidden" name="service_editor" value="{{ $editorId }}">
    <div class="form-grid" data-stage="0">
    <label>Name<input class="form-control" name="name" value="{{ $service?->name }}" required></label>
    <label>Category<input class="form-control" name="category" value="{{ $service?->category }}" required></label>
    <label>Minimum (USD cents)<input class="form-control" type="number" name="min_price_cents" min="1" value="{{ $service?->min_price_cents }}" required><output class="money-input-preview" data-money-placeholder></output></label>
    </div>
    <div class="form-grid" data-stage="1">
    @foreach(['concepts', 'revisions', 'deliverables', 'days'] as $factor)
        <label>Extra charge for {{ $factor }} (cents)<input class="form-control" type="number" min="0" name="{{ $factor }}" value="{{ $service?->pricing_rules[$factor] ?? 0 }}" data-money-cents><output class="money-input-preview" data-money-placeholder></output></label>
    @endforeach
    <label class="choice"><input type="checkbox" name="is_active" value="1" @checked($service?->is_active ?? true)> Active</label>
    </div>
    <button class="btn btn-primary" data-finish>Save service</button>
</form></article>
