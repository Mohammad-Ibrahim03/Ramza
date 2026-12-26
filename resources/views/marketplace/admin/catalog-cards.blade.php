@php($isPlan = $kind === 'plan')
<section class="section">
    <div class="section-head"><h2>{{ $heading }}</h2><button type="button" class="btn btn-primary" data-editor-toggle="add-{{ $kind }}" aria-controls="add-{{ $kind }}" aria-expanded="false">+ Add {{ $kind }}</button></div>
    @include('marketplace.admin.catalog-editor', ['entry' => null, 'editorId' => 'add-'.$kind])
    <div class="tile-grid admin-catalog-grid">
        @forelse($entries as $entry)
            @php($editorId = 'edit-'.$kind.'-'.$entry->id)
            <article class="panel admin-catalog-card">
                <div class="section-head"><span class="pill">{{ Str::headline($isPlan ? $entry->audience : $entry->category) }}</span>
                    @if(!$isPlan)<span class="pill">{{ $entry->is_active ? 'Active' : 'Inactive' }}</span>@endif
                </div>
                <h3>{{ $entry->name }}</h3>
                <p class="catalog-price">${{ number_format(($isPlan ? $entry->price_cents : $entry->min_price_cents) / 100, 2) }} <small>{{ $isPlan ? '/ month' : 'minimum' }}</small></p>
                @if($isPlan)<p>{{ $entry->code }} · Boost {{ $entry->boost_weight }} @if($entry->gives_badge) · Includes badge @endif</p>@endif
                <div class="actions">
                    <button type="button" class="btn btn-outline-primary" data-editor-toggle="{{ $editorId }}" aria-controls="{{ $editorId }}" aria-expanded="false">
                        @include('layouts.partials.icon', ['icon' => 'edit'])
                        Edit {{ $kind }}
                    </button>
                    @include('marketplace.partials.delete-entry', ['dialogId' => 'delete-'.$kind.'-'.$entry->id, 'deleteUrl' => route($isPlan ? 'admin.plans.destroy' : 'admin.services.destroy', $entry), 'entryLabel' => $kind, 'withIcon' => true])
                </div>
                @include('marketplace.admin.catalog-editor')
            </article>
        @empty <p>No {{ $heading === 'Plans' ? 'plans' : 'services' }} available.</p> @endforelse
    </div>
    {{ $entries->links() }}
</section>
