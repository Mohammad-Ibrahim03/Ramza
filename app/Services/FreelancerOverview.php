<?php

namespace App\Services;

use App\Models\Payment;
use App\Models\Project;
use App\Models\FreelancerProfile;
use App\Models\Subscription;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class FreelancerOverview
{
    public function for(string $id, int $days): array
    {
        $today = CarbonImmutable::today('UTC');
        $start = $today->subDays($days - 1);
        $projects = Project::where('freelancer_id', $id);
        $counts = (clone $projects)->selectRaw('status, COUNT(*) AS total')->groupBy('status')->pluck('total', 'status');
        $settlements = Payment::query()->join('projects', 'projects.id', '=', 'payments.project_id')
            ->where('projects.freelancer_id', $id)->where('payments.kind', 'payout')
            ->where('payments.status', 'settled')->where('payments.currency', 'USD');
        $due = (clone $projects)->join('invoices', 'invoices.proposal_id', '=', 'projects.proposal_id')
            ->where('projects.status', 'released')->where('invoices.currency', 'USD')
            ->whereExists(fn ($query) => $query->selectRaw('1')->from('payments')
                ->whereColumn('payments.project_id', 'projects.id')->where('payments.kind', 'final')->where('payments.status', 'settled'))
            ->selectRaw('COALESCE(SUM(invoices.subtotal_cents - ROUND(invoices.subtotal_cents * invoices.freelancer_fee_bps / 10000)), 0) AS due')
            ->value('due');
        $payouts = (clone $settlements)->whereBetween('payments.settled_at', [$start, $today->endOfDay()])
            ->selectRaw('DATE(payments.settled_at) AS activity_day, SUM(payments.amount_cents) AS total')
            ->groupByRaw('DATE(payments.settled_at)')->get()->pluck('total', 'activity_day');
        $deliveries = (clone $projects)->whereBetween('delivered_at', [$start, $today->endOfDay()])
            ->selectRaw('DATE(delivered_at) AS activity_day, COUNT(*) AS total')
            ->groupByRaw('DATE(delivered_at)')->get()->pluck('total', 'activity_day');

        $timeline = collect(range(0, $days - 1))->map(function (int $offset) use ($start, $payouts, $deliveries) {
            $day = $start->addDays($offset);

            return ['label' => $day->format('D'), 'date' => $day->format('M j'), 'day' => $day,
                'payout' => (int) ($payouts[$day->toDateString()] ?? 0),
                'deliveries' => (int) ($deliveries[$day->toDateString()] ?? 0)];
        });
        $payoutPeriods = $days === 30
            ? $timeline->groupBy(fn (array $point) => $point['day']->startOfWeek()->toDateString())->map(fn ($week) => [
                'date' => $week->first()['date'].' – '.$week->last()['date'], 'payout' => $week->sum('payout'),
            ])->values()
            : $timeline;
        $peak = max(400, $payoutPeriods->max('payout'));
        $unit = 10 ** floor(log10($peak / 4));
        $tick = (int) (ceil($peak / (4 * $unit)) * $unit);
        $payoutPoints = $payoutPeriods->map(fn (array $period, int $index) => [
            ...$period,
            'x' => round(12 + 576 * $index / max(1, $payoutPeriods->count() - 1), 2),
            'y' => round(148 - 136 * $period['payout'] / ($tick * 4), 2),
        ]);
        $activityStart = $today->subDays(6);
        $dwell = DB::table('analytics_events')->where('user_id', $id)->where('event', 'page_leave')
            ->whereNotNull('duration_ms')->whereBetween('created_at', [$activityStart, $today->endOfDay()])
            ->selectRaw('DATE(created_at) AS activity_day, SUM(duration_ms) AS total')
            ->groupByRaw('DATE(created_at)')->get()->pluck('total', 'activity_day');
        $activity = collect(range(0, 6))->map(function (int $offset) use ($activityStart, $dwell) {
            $day = $activityStart->addDays($offset);

            return ['date' => $day->format('M j'), 'minutes' => ($dwell[$day->toDateString()] ?? 0) / 60000];
        });
        $pipeline = collect([
            ['In production', '#bd8eff', $counts->only(['in_progress', 'delivered', 'awaiting_final_payment'])->sum()],
            ['Waiting for deposit', '#769cff', (int) $counts->get('awaiting_deposit', 0)],
            ['In review', '#ffbe87', (int) $counts->get('released', 0)],
            ['Completed', '#77dbb8', (int) $counts->get('completed', 0)],
            ['Disputed or cancelled', '#9580a8', $counts->only(['disputed', 'cancelled'])->sum()],
        ]);
        $position = 0;
        $segments = $pipeline->filter(fn (array $entry) => $entry[2] > 0)->map(function (array $entry) use (&$position, $counts) {
            $start = $position;
            $position += $entry[2] * 100 / $counts->sum();

            return "{$entry[1]} {$start}% {$position}%";
        })->implode(', ');

        return [
            'due' => (int) $due,
            'recorded' => (int) $settlements->sum('payments.amount_cents'),
            'tips' => Payment::query()->join('projects', 'projects.id', '=', 'payments.project_id')
                ->where('projects.freelancer_id', $id)->where('payments.kind', 'tip')->where('payments.status', 'settled')
                ->whereBetween('payments.settled_at', [$start, $today->endOfDay()])
                ->groupBy('payments.currency')->selectRaw('payments.currency, SUM(payments.amount_cents) AS total')
                ->pluck('total', 'currency'),
            'counts' => $counts, 'timeline' => $timeline, 'payoutPeriods' => $payoutPeriods,
            'payoutPoints' => $payoutPoints, 'payoutTicks' => [$tick * 4, $tick * 3, $tick * 2, $tick, 0],
            'visibility' => $this->visibility($id, $start, $today->addDay(), $days),
            'hasVisibilityInsights' => Subscription::paidPlan($id, 'freelancer')?->enables('visibility_insights') ?? false,
            'activity' => $activity, 'hasActivity' => $dwell->isNotEmpty(),
            'rating' => FreelancerProfile::find($id, ['user_id', 'rating_avg', 'rating_count']),
            'pipeline' => $pipeline, 'segments' => $segments,
            'upcoming' => (clone $projects)->whereIn('status', ['awaiting_deposit', 'in_progress'])
                ->whereBetween('deadline_at', [$today, $today->addDays(6)->endOfDay()])
                ->with('proposal:id,requirements')->orderBy('deadline_at')->orderBy('id')->limit(5)->get(),
        ];
    }

    private function visibility(string $id, CarbonImmutable $start, CarbonImmutable $end, int $days): array
    {
        $path = route('talent.show', $id, false);
        $events = DB::table('analytics_events')->whereIn('event', ['page_view', 'profile_impression'])
            ->where('path', $path)->where(fn ($query) => $query->whereNull('user_id')->orWhere('user_id', '!=', $id))
            ->where('created_at', '>=', $start->subDays($days))->where('created_at', '<', $end);
        $stats = $events->selectRaw(
            "SUM(event = 'page_view' AND created_at >= ?) AS views,
             SUM(event = 'page_view' AND created_at < ?) AS prior_views,
             SUM(event = 'profile_impression' AND created_at >= ?) AS impressions,
             COUNT(DISTINCT CASE WHEN event = 'profile_impression' AND created_at >= ? THEN session_id END) AS reach",
            [$start, $start, $start, $start]
        )->first();
        $allImpressions = DB::table('analytics_events')->where('event', 'profile_impression')
            ->where('created_at', '>=', $start)->where('created_at', '<', $end)->count();
        $views = (int) $stats->views;
        $prior = (int) $stats->prior_views;
        $impressions = (int) $stats->impressions;

        return ['views' => $views, 'impressions' => $impressions, 'reach' => (int) $stats->reach,
            'share' => $allImpressions ? 100 * $impressions / $allImpressions : null,
            'growth' => $prior ? 100 * ($views - $prior) / $prior : null];
    }
}
