<section class="panel" aria-labelledby="profile-services">
    <div class="profile-section-bar"><h2 id="profile-services">Services</h2>
        @if($isOwner)
            @component('marketplace.profile.edit-section', ['id' => 'edit-profile-services', 'title' => 'Edit services', 'action' => route('portfolio.price'), 'method' => 'POST'])
                <p class="text-muted mb-0">Edit your starting prices or add a service. Choose “Arrange services” to change which services appear first.</p>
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
    @if($services->count() > 1)
        <div class="service-summary">
            <span>{{ $services->count() }} services</span>
            @if($isOwner)<button type="button" class="text-link" data-order-toggle aria-expanded="false">Arrange services</button>@endif
            <button type="button" class="text-link" data-more-services hidden>More ↓</button>
        </div>
        @if($isOwner)
            <form method="post" action="{{ route('portfolio.order') }}" id="service-order" hidden data-no-draft>
                @csrf @method('PATCH')
                <small>Drag services or use the arrows. The first appears at the top.</small>
                <p class="visually-hidden" aria-live="polite" data-move-status></p>
            </form>
        @endif
    @endif
    <ul class="profile-service-list @if($isOwner) profile-service-list-owner @endif" aria-labelledby="profile-services" @if($services->count() > 4) tabindex="0" @endif>
    @forelse($services as $service)
        <li data-offer="{{ $service->id }}">
            @if($isOwner && $services->count() > 1)
                <div class="offer-move" hidden>
                    <input type="hidden" name="order[]" form="service-order" value="{{ $service->id }}">
                    <button type="button" class="btn btn-outline-primary" data-shift="-1" aria-label="Move {{ $service->name }} up">↑</button>
                    <button type="button" class="btn btn-outline-primary" data-shift="1" aria-label="Move {{ $service->name }} down">↓</button>
                </div>
            @endif
            <div><strong>{{ $service->name }}</strong><small>{{ Str::headline($service->category) }}</small></div>
                <span>From ${{ number_format($service->price_from_cents / 100, 2) }} USD</span>
                @if($isOwner)
                    @include('marketplace.partials.delete-entry', ['dialogId' => 'remove-profile-offer-'.$service->id, 'deleteUrl' => route('portfolio.services.destroy', $service->id), 'entryLabel' => 'service offer', 'iconOnly' => true])
                @endif
        </li>
    @empty
        <li class="empty-state">No services listed yet.</li>
    @endforelse
    </ul>
    @if($isOwner && $services->count() > 1)
        <div class="actions" data-order-save hidden>
            <button type="button" class="btn btn-outline-primary" data-order-cancel>Cancel</button>
            <button form="service-order" class="btn btn-primary">Save order</button>
        </div>
    @endif
</section>
