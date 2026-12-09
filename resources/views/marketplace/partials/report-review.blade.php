@include('marketplace.partials.report-dialog', [
    'reportId' => 'report-review-'.($reportContext ?? 'page').'-'.$review->id,
    'reportLabel' => 'Report',
    'reportUrl' => route('reviews.report', $review),
    'reportPrompt' => 'Why are you reporting this comment?',
    'reportMin' => 5,
    'reportMax' => 1000,
])
