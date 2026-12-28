@php
    $isWork = $list === 'work';
    $heading = $isWork ? 'Selected collaborations' : 'Feedback from freelancers';
    $collection = $isWork ? 'projects' : 'reviews';
@endphp
<section class="panel member-gallery" id="{{ $list }}" data-member-gallery="{{ $list }}"
         data-page="{{ $items->currentPage() }}" data-more="{{ (int) $items->hasMorePages() }}">
    <div class="buyer-pair">
        <h2>{{ $heading }}</h2>
        @if($items->count() && $isWork)
            <button type="button" class="btn btn-outline-primary" data-open-dialog="all-{{ $list }}" aria-haspopup="dialog">
                View all {{ $collection }}
            </button>
        @endif
    </div>
    @if(!$items->count())
        <p class="text-muted">{{ $isWork ? 'No published collaborations yet.' : 'No reviews to display yet.' }}</p>
    @else
        <div class="{{ $isWork ? 'member-work' : 'member-feedback' }}">
            @unless($isWork)
                <article class="member-average">
                    <h3>Average rating</h3>
                    <strong>{{ number_format($ratings->average,2) }}<small> / 5</small></strong>
                    @foreach(range(5,1) as $star)
                        @php($votes = (int) $ratings->{'stars_'.$star})
                        <div class="member-distribution">
                            <span>{{ $star }} ★</span>
                            <progress aria-label="{{ $star }} stars" max="{{ $ratings->total }}" value="{{ $votes }}"></progress>
                            <b>{{ $votes }}</b>
                        </div>
                    @endforeach
                </article>
            @endunless
            <div>
                <div data-samples class="{{ $isWork ? 'commission-grid' : 'member-slide' }}">
                    @include('marketplace.partials.member-items', compact('list','items'))
                </div>
                @if(!$isWork && $items->count() > 1)
                    <small class="member-position" data-position="{{ $ratings->total }}"></small>
                @endif
                @unless($isWork)
                    <button type="button" class="btn btn-outline-primary" data-open-dialog="all-reviews" aria-haspopup="dialog">
                        View all {{ $ratings->total }} {{ Str::plural('review', $ratings->total) }}
                    </button>
                @endunless
            </div>
        </div>
        <dialog class="member-modal" id="all-{{ $list }}" aria-labelledby="{{ $list }}-heading">
            <div class="buyer-pair">
                <h2 id="{{ $list }}-heading">{{ $isWork ? 'All published projects' : 'All reviews' }}</h2>
                <form method="dialog"><button class="round-arrow" aria-label="Close {{ $collection }}" autofocus>×</button></form>
            </div>
            @unless($isWork)
                <div class="member-stars" role="group" aria-label="Filter reviews by rating">
                    <button type="button" data-stars="" aria-pressed="true">All</button>
                    @foreach(range(5,1) as $stars)
                        <button type="button" data-stars="{{ $stars }}" aria-pressed="false" aria-label="{{ $stars }} stars">{{ $stars }} ★</button>
                    @endforeach
                </div>
            @endunless
            <div data-results class="{{ $isWork ? 'commission-grid' : 'member-comments' }}"></div>
            <div role="status" data-loading></div>
            <button type="button" class="btn btn-outline-primary" data-next>Load more {{ $collection }}</button>
        </dialog>
    @endif
</section>
