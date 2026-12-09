<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\Project;
use App\Models\Proposal;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProjectPulseController extends Controller
{
    public function __invoke(Request $request)
    {
        $validated = $request->validate(['timezone' => ['nullable', 'timezone:all_with_bc'], 'tab' => ['nullable', Rule::in(['week', 'projects', 'payments'])],
            'page' => ['nullable', 'integer', 'min:1', 'max:10000'],
            'range' => ['nullable', Rule::in(['week', 'today', 'tomorrow', 'next_week', 'overdue', 'month', 'all'])],
            'status' => ['nullable', Rule::in(array_keys(Project::STATUS_LABELS))],
            'kind' => ['nullable', Rule::in(['deposit', 'final', 'payout'])]]);
        $tab = $validated['tab'] ?? 'week';
        $range = $validated['range'] ?? 'week';
        $now = CarbonImmutable::now($request->user()->timezone ?? $validated['timezone'] ?? \App\Support\LocalTime::zone($request));
        $userId = $request->user()->id;
        $projects = Project::where('freelancer_id', $userId);
        $open = (clone $projects)->whereNotIn('status', ['completed', 'cancelled']);
        [$start, $end] = match ($range) {
            'today' => [$now->startOfDay(), $now->endOfDay()],
            'tomorrow' => [$now->addDay()->startOfDay(), $now->addDay()->endOfDay()],
            'next_week' => [$now->addWeek()->startOfWeek(), $now->addWeek()->endOfWeek()],
            'month' => [$now->startOfMonth(), $now->endOfMonth()],
            'overdue' => [null, $now],
            'all' => [null, null],
            default => [$tab === 'week' ? null : $now->startOfWeek(), $now->endOfWeek()],
        };

        $payments = Payment::query()->join('projects', 'projects.id', '=', 'payments.project_id')
                ->where('projects.freelancer_id', $userId)->where('payments.status', 'settled')
                ->whereIn('payments.kind', ['deposit', 'final', 'payout'])
                ->where('payments.settled_at', '<=', $now->utc());

        if ($tab === 'payments') {
            $payments->when($start, fn ($query) => $query->where('payments.settled_at', '>=', $start->utc()))
                ->when($end, fn ($query) => $query->where('payments.settled_at', '<=', $end->utc()))
                ->when($validated['kind'] ?? null, fn ($query, $kind) => $query->where('payments.kind', $kind));
        }
        $projectRecords = isset($validated['status']) && $tab === 'projects'
            ? (clone $projects)->where('status', $validated['status']) : (clone $open);
        $records = $tab === 'payments'
            ? (clone $payments)->orderByDesc('payments.settled_at')->orderByDesc('payments.id')
                ->toBase()->paginate(8, ['payments.kind', 'payments.amount_cents', 'payments.currency', 'payments.settled_at',
                    'projects.id as project_id', 'projects.proposal_id'])
            : $projectRecords->when($tab === 'week', fn ($query) => $query->where(function ($deadlines) use ($start, $end) {
                foreach (['in_progress' => 'deadline_at', 'released' => 'objection_ends_at'] as $status => $column) {
                    $deadlines->orWhere(fn ($record) => $record->where('status', $status)->whereNotNull($column)
                        ->when($start, fn ($dated) => $dated->where($column, '>=', $start->utc()))
                        ->when($end, fn ($dated) => $dated->where($column, '<=', $end->utc())));
                }
            }))->orderByRaw("CASE WHEN status = 'released' THEN objection_ends_at ELSE deadline_at END IS NULL")
                ->orderByRaw("CASE WHEN status = 'released' THEN objection_ends_at ELSE deadline_at END")
                ->orderBy('id')->paginate(8, ['id', 'proposal_id', 'status', 'deadline_at', 'objection_ends_at']);

        $proposals = Proposal::whereIn('id', $records->getCollection()->pluck('proposal_id'))
            ->get(['id', 'requirements'])->keyBy('id');
        $items = $records->getCollection()->map(function ($item) use ($tab, $proposals, $now) {
            $title = $proposals->get($item->proposal_id)?->displayTitle() ?? 'Project';
            if ($tab === 'payments') {
                $labels = ['deposit' => 'Client deposit paid', 'final' => 'Client balance paid', 'payout' => 'Freelancer payout recorded'];
                return ['title' => $title, 'url' => route('projects.show', $item->project_id),
                    'detail' => $labels[$item->kind].' · '.$item->currency.' '.number_format($item->amount_cents / 100, 2),
                    'date' => CarbonImmutable::parse($item->settled_at, 'UTC')->setTimezone($now->timezone)->format('D, M j')];
            }

            $date = match ($item->status) {
                'released' => $item->objection_ends_at,
                'in_progress' => $item->deadline_at,
                default => null,
            };
            $dateLabel = $item->status === 'released' ? 'Review ends' : 'Delivery due';
            return ['title' => $title, 'url' => route('projects.show', $item), 'detail' => Project::STATUS_LABELS[$item->status] ?? $item->status,
                'date' => $date ? ($date->isPast() ? 'Past due' : $dateLabel).' · '.$date->copy()->setTimezone($now->timezone)->format('D, M j') : null];
        });

        $summary = $tab === 'week' && $range === 'week' ? ['open_projects' => $open->count(),
            'weekly_payments' => $payments->where('payments.settled_at', '>=', $now->startOfWeek()->utc())->count()] : [];
        if ($tab === 'payments' && ($validated['kind'] ?? null) === 'payout' && $records->onFirstPage()) {
            $summary['payout_totals'] = $payments->groupBy('payments.currency')
                ->selectRaw('payments.currency, SUM(payments.amount_cents) AS amount_cents')->toBase()->get();
        }
        return response()->json(['items' => $items, 'page' => $records->currentPage(), 'more' => $records->hasMorePages(),
            'total' => $records->total(), 'week' => $now->startOfWeek()->format('M j').' – '.$now->endOfWeek()->format('M j'), ...$summary])
            ->header('Cache-Control', 'private, no-store');
    }
}
