<span class="review-rating" aria-label="{{ $review->rating }} out of 5 stars">{{ str_repeat('★', $review->rating) }}</span>
@if($review->comment && !$review->comment_hidden_at)<blockquote class="profile-review">{{ $review->comment }}</blockquote>@endif
@include('layouts.partials.local-time', ['value' => $review->created_at, 'format' => 'date'])
@if(auth()->id() === $review->reviewee_id && $review->comment && !$review->comment_hidden_at)
    @include('marketplace.partials.report-review')
@endif
