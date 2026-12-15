@if(auth()->user()?->role === 'freelancer')
@inject('freelancerPageStats', 'App\Services\FreelancerPageStats')
@php($workspaceStats = $freelancerPageStats->forPage(request()->route()->getName(), auth()->id(), [
    'overviewCounts' => $summary['counts'] ?? null,
    'counts' => $counts ?? null,
    'agenda' => $agenda ?? null,
    'overdue' => $overdue ?? null,
    'unreadByThread' => $unreadByThread ?? null,
    'messages' => $messages ?? null,
    'jobs' => $jobs ?? null,
    'hasApplied' => $hasApplied ?? false,
    'plans' => $plans ?? null,
    'currentPlan' => $currentPlan ?? null,
    'subscription' => $subscription ?? null,
    'plan' => $plan ?? null,
    'quote' => $quote ?? null,
    'ticket' => $ticket ?? null,
    'held' => $held ?? null,
    'project' => $project ?? null,
    'files' => $files ?? null,
    'payments' => $payments ?? null,
    'proposal' => $proposal ?? null,
    'unread' => $unread ?? 0,
    'account' => $account ?? null,
    'latest' => $latest ?? null,
]))
@if($workspaceStats)
    <section class="studio-page-stats" aria-label="Workspace statistics">
        @foreach($workspaceStats as [$statLabel, $statValue, $statIcon])
            <article class="studio-stat">
                <span class="studio-stat-icon">@include('layouts.partials.icon', ['icon' => $statIcon])</span>
                <div><h2>{{ $statLabel }}</h2><strong>{{ is_numeric($statValue) ? number_format($statValue) : $statValue }}</strong>
                    @if(request()->routeIs('jobs.show') && $loop->first)<small>Across all jobs</small>@endif
                </div>
            </article>
        @endforeach
    </section>
@endif
@endif
