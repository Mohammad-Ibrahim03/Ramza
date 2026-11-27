@foreach($reviews as $review)
    <article class="profile-review-list-item">
        @include('marketplace.profile.review-entry')
    </article>
@endforeach
