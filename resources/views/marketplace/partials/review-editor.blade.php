<section class="panel section">
    <h2>{{ $myReview ? 'Edit your review' : 'Leave a review' }}</h2>
    <p>Rate {{ $participants[$revieweeId]->full_name }}. You can update the same review any time.</p>
    <form class="form-grid" method="POST" action="{{ route('projects.review', $project) }}">@csrf
        <fieldset class="review-stars">
            <legend>Rating</legend>
            <div>
            @foreach(range(1,5) as $star)
                <input type="radio" id="review-star-{{ $star }}" name="rating" value="{{ $star }}" @checked((int) old('rating', $myReview?->rating) === $star) required>
                <label for="review-star-{{ $star }}" aria-label="{{ $star }} {{ Str::plural('star', $star) }}" title="{{ $star }} {{ Str::plural('star', $star) }}"><span aria-hidden="true">&#9733;</span><span class="visually-hidden">{{ $star }} stars</span></label>
            @endforeach
            </div>
        </fieldset>
        <label>Comment<textarea class="form-control" name="comment" maxlength="2000" rows="3">{{ old('comment', $myReview?->comment) }}</textarea></label>
        <button class="btn btn-primary">{{ $myReview ? 'Save review' : 'Submit review' }}</button>
    </form>
</section>
