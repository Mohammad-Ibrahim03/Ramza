@foreach($reviews as $review)
    <article class="profile-review-list-item">
        @include('marketplace.profile.review-entry', ['reportContext' => 'list'])
    </article>
@endforeach
