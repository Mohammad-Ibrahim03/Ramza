    @if($receivedReview)
        <section class="panel section"><small class="eyebrow">From the {{ auth()->id() === $project->client_id ? "freelancer" : "client" }}</small><h2>Review from {{ $participants[$revieweeId]->full_name }}</h2>
            <span class="review-rating" aria-label="{{ $receivedReview->rating }} out of 5 stars">{{ str_repeat('★', $receivedReview->rating) }}</span>
            @if($receivedReview->comment_hidden_at)<p>Comment hidden.</p>
            @elseif($receivedReview->comment)<p class="message">{{ $receivedReview->comment }}</p>@include('marketplace.partials.report-review', ['review' => $receivedReview])@endif
        </section>
    @endif
