<section class="panel" aria-labelledby="profile-services">
    <div class="section-head"><h2 id="profile-services">Services</h2>
        @if($isOwner)
            @component('marketplace.profile.edit-section', ['id' => 'edit-profile-services', 'title' => 'Edit services', 'action' => route('portfolio.price'), 'method' => 'POST'])
                @foreach($serviceOffers as $offer)
                    <label>{{ $offer->name }} (USD cents)
                        <input class="form-control" type="number" name="prices[{{ $offer->id }}]" min="1" max="100000000"
                            value="{{ old('prices.'.$offer->id, $offer->price_from_cents) }}" required>
                    </label>
                @endforeach
                @if($availableServices->isNotEmpty())
                    <label>Add a service<select class="form-select" name="service_id">
                        <option value="">Choose a service (optional)</option>
                        @foreach($availableServices as $option)
                            <option value="{{ $option->id }}" @selected(old('service_id') == $option->id)>{{ $option->name }} · minimum {{ $option->min_price_cents }} cents</option>
                        @endforeach
                    </select></label>
                    <label>New service price (USD cents)<input class="form-control" type="number" name="price_from_cents" min="1" max="100000000" value="{{ old('price_from_cents') }}"></label>
                @endif
            @endcomponent
        @endif
    </div>
    <ul class="profile-service-list">
    @forelse($services as $service)
        <li><div><strong>{{ $service->name }}</strong><small>{{ Str::headline($service->category) }}</small></div>
            <span>From ${{ number_format($service->price_from_cents / 100, 2) }} USD</span>
        </li>
    @empty
        <li class="empty-state">No services listed yet.</li>
    @endforelse
    </ul>
    {{ $services->links() }}
</section>
