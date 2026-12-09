<section class="panel" id="my-services">
    <div class="section-head"><h2>Services</h2><button class="btn btn-primary" type="button" data-open-dialog="add-service">Offer a service</button></div>
    <ul class="work-offers">
        @forelse($offers as $offer)
            <li><strong>{{ $offer->name }}</strong><span>${{ number_format($offer->price_from_cents / 100, 2) }}</span>
                <div class="actions mb-0 mt-0">
                    @if($offer->is_active)
                    <button class="btn btn-outline-primary" type="button" data-open-dialog="edit-service-{{ $offer->id }}">@include('layouts.partials.icon', ['icon' => 'edit']) Edit price</button>
                    @include('marketplace.work.service-dialog', ['offer' => $offer])
                    @else <span class="pill">Unavailable</span> @endif
                    @include('marketplace.partials.delete-entry', ['dialogId' => 'remove-work-offer-'.$offer->id, 'deleteUrl' => route('portfolio.services.destroy', $offer->id), 'entryLabel' => 'service offer', 'withIcon' => true])
                </div>
            </li>
        @empty <li>No services added yet.</li> @endforelse
    </ul>
    {{ $offers->links() }}
    @include('marketplace.work.service-dialog', ['offer' => null])
</section>
