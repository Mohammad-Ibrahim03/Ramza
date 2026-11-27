<dialog class="operation-dialog" id="{{ $offer ? 'edit-service-'.$offer->id : 'add-service' }}" aria-label="{{ $offer ? 'Edit price' : 'Offer a service' }}">
    <form method="dialog" class="dialog-close"><button class="btn btn-outline-primary" aria-label="Close">&times;</button></form>
    <h3>{{ $offer?->name ?? 'Offer a service' }}</h3>
    <form class="form-grid" method="POST" action="{{ route('portfolio.price') }}">@csrf
        @if($offer)
            <input type="hidden" name="service_id" value="{{ $offer->id }}">
        @else
            <label>Service<select class="form-select" name="service_id" required>
                @foreach($services as $service)
                    <option value="{{ $service->id }}">{{ $service->name }} · minimum {{ $service->min_price_cents }} cents</option>
                @endforeach
            </select></label>
        @endif
        <label>Starting price (USD cents)<input class="form-control" name="price_from_cents" type="number" min="1" value="{{ $offer?->price_from_cents }}" required></label>
        <button class="btn btn-primary">Save price</button>
    </form>
</dialog>
