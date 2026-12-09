@inject('adminPageStats', 'App\Services\AdminPageStats')
@php($pageStats = $adminPageStats->forPage($section, [
    'user' => $user ?? null,
    'project' => $project ?? null,
    'ticket' => $ticket ?? null,
    'application' => $application ?? null,
    'payments' => $payments ?? null,
    'deliverables' => $deliverables ?? null,
    'deliveryRecords' => $deliveryRecords ?? null,
    'held' => $held ?? null,
    'notificationTotal' => $notificationTotal ?? null,
    'unread' => $unread ?? null,
]))
@if($pageStats)
    <section class="admin-kpis admin-page-stats" aria-label="Section statistics">
        @foreach($pageStats as [$statLabel, $statValue, $statIcon])
            <article class="admin-surface admin-kpi">
                <div><h2>{{ $statLabel }}</h2><span class="admin-kpi-icon">@include('layouts.partials.icon', ['icon' => $statIcon])</span></div>
                <strong>{{ is_numeric($statValue) ? number_format($statValue) : $statValue }}</strong>
            </article>
        @endforeach
    </section>
@endif
