<section class="panel section project-review-editor">
    <small class="eyebrow">Your review</small>
    <h2>{{ $myReview ? 'Edit your review' : 'Leave a review' }}</h2>
    <p>Rate {{ $participants[$revieweeId]->full_name }} for this project. Edits only affect this project's review.</p>
    <form class="form-grid" method="POST" action="{{ route('projects.review', $project) }}">@csrf
        @php($criteria = auth()->id() === $project->client_id ? \App\Models\Review::CRITERIA : ['rating' => 'Rating'])
        <div class="review-criteria-inputs">
        @foreach($criteria as $field => $label)
        <fieldset class="review-stars">
            <legend>{{ $label }}</legend>
            <div>
            @foreach(range(1,5) as $star)
                <input type="radio" id="review-{{ $field }}-{{ $star }}" name="{{ $field }}" value="{{ $star }}" @checked((int) old($field, $myReview?->{$field}) === $star) required>
                <label for="review-{{ $field }}-{{ $star }}" title="{{ $star }} {{ Str::plural('star', $star) }}"><span aria-hidden="true">&#9733;</span><span class="visually-hidden">{{ $star }} {{ Str::plural('star', $star) }}</span></label>
            @endforeach
            </div>
            @if($field === 'feedback_handling_rating')
                <div class="review-criteria-skip">
                    <input type="radio" id="review-feedback-skip" name="{{ $field }}" value="" @checked(old($field, $myReview?->{$field}) === null) required>
                    <label for="review-feedback-skip">No revisions requested</label>
                </div>
            @endif
        </fieldset>
        @endforeach
        </div>
        <label>Comment<textarea class="form-control" name="comment" maxlength="2000" rows="3">{{ old('comment', $myReview?->comment) }}</textarea></label>
        <button class="btn btn-primary">{{ $myReview ? 'Save review' : 'Submit review' }}</button>
    </form>
</section>
