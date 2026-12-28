@if(!$review->comment_hidden_at && $review->relationLoaded('clientAuthor') && ($author = $review->clientAuthor))
    @if(auth()->user()?->is_active)
        <a class="text-link" href="{{ route('account.member',$author) }}">{{ $author->profileName() }} ↗</a>
    @elseif($author->member_slug && ($author->member_details['public'] ?? false))
        <a class="text-link" href="{{ route('members.named',$author->member_slug) }}">{{ $author->profileName() }} ↗</a>
    @endif
@endif
<span class="review-rating" aria-label="{{ $review->rating }} out of 5 stars">{{ str_repeat('★', $review->rating) }}</span>
@if(collect(array_keys(\App\Models\Review::CRITERIA))->contains(fn ($field) => $review->{$field} !== null))
    <ul class="review-criterion-scores">
        @foreach(\App\Models\Review::CRITERIA as $field => $label)
            @if($review->{$field} !== null)<li>{{ $label }} <strong>{{ $review->{$field} }}/5</strong></li>@endif
        @endforeach
    </ul>
@endif
@if($review->comment && !$review->comment_hidden_at)<blockquote class="profile-review">{{ $review->comment }}</blockquote>@endif
@include('layouts.partials.local-time', ['value' => $review->created_at, 'format' => 'date'])
@if($review->comment && !$review->comment_hidden_at)
    <div class="review-actions">
        @include('marketplace.partials.reaction', ['record' => $review, 'icon' => 'thumb', 'action' => route('reviews.helpful', $review)])
        @if(auth()->id() === $review->reviewee_id)
            @include('marketplace.partials.report-review')
        @endif
    </div>
@endif
