<div class="job-company">
    @if($job->employer) @include('marketplace.partials.user-avatar', ['person' => $job->employer]) @endif
    <div><a href="{{ route('account.member', $job->client_id) }}">{{ $job->company?->company_name ?? $job->employer?->full_name ?? 'RAMZA client' }}</a>
        <small class="job-posted">Posted @include('layouts.partials.local-time', ['value' => $job->created_at, 'format' => 'date'])</small></div>
</div>
