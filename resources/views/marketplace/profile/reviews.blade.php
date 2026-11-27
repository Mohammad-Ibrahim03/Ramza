<section class="panel profile-reviews" aria-labelledby="profile-reviews-heading" data-review-slider>
    <div class="profile-section-bar">
        <div><h2 id="profile-reviews-heading">Client reviews</h2>
            @if($profile->rating_count)<p>{{ number_format($profile->rating_avg, 1) }}/5 &middot; {{ $profile->rating_count }} {{ Str::plural('review', $profile->rating_count) }}</p>@endif
        </div>
        <div class="actions">
        @if($reviews->count() > 1)
            <div class="profile-review-controls" hidden data-review-controls>
                <button type="button" data-review-step="-1" aria-label="Previous review">&larr;</button>
                <button type="button" data-review-step="1" aria-label="Next review">&rarr;</button>
            </div>
        @endif
        @if($reviews->total())
            <button type="button" class="btn btn-outline-primary" data-open-dialog="profile-all-reviews">All reviews</button>
        @endif
        </div>
    </div>
    @forelse($reviews as $review)
        <article class="profile-review-slide" data-review-slide>
            @include('marketplace.profile.review-entry')
        </article>
    @empty
        <p>No client reviews yet.</p>
    @endforelse
    <span class="visually-hidden" aria-live="polite" data-review-status></span>
    <noscript>{{ $reviews->links() }}</noscript>
</section>
@if($reviews->total())
    <dialog class="operation-dialog profile-review-dialog" id="profile-all-reviews" aria-labelledby="profile-all-reviews-title" data-review-list-url="{{ route('talent.reviews', $profile->user_id) }}">
        <form method="dialog" class="dialog-close"><button class="btn btn-outline-primary" aria-label="Close reviews">&times;</button></form>
        <h2 id="profile-all-reviews-title">All reviews</h2>
        <label class="profile-review-filter">Filter by rating
            <select class="form-select" data-review-rating>
                <option value="">All ratings</option>
                @foreach(range(5, 1) as $rating)
                    <option value="{{ $rating }}">{{ $rating }} {{ Str::plural('star', $rating) }}</option>
                @endforeach
            </select>
        </label>
        <div class="profile-review-list" data-review-list></div>
        <p class="profile-review-list-status" role="status" tabindex="-1" data-review-list-status></p>
        <button type="button" class="btn btn-outline-primary" data-review-more hidden>Show more</button>
        <div data-review-sentinel aria-hidden="true"></div>
    </dialog>
@endif
