<details class="review-report">
    <summary>Report comment</summary>
    <form class="form-grid" action="{{ route('reviews.report', $review) }}" method="POST">@csrf
        <label>Why are you reporting this comment?<textarea class="form-control" name="reason" rows="2" minlength="5" maxlength="1000" required></textarea></label>
        <button class="btn btn-outline-danger">Send report</button>
    </form>
</details>
