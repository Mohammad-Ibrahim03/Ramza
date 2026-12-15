<?php

namespace App\Http\Controllers;

use App\Models\AnalyticsEvent;
use App\Models\Application;
use App\Models\AuditLog;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\Project;
use App\Models\Review;
use App\Models\Service;
use App\Models\Ticket;
use App\Services\MarketplaceEvents;
use App\Services\MarketplaceSettings;
use App\Support\WorkspaceFragment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminController extends Controller
{
    public function index(Request $request, MarketplaceSettings $settings, \App\Services\AdminMarketplaceSummary $summary)
    {
        $projectStates = Project::STATUS_LABELS;
        $data = $request->validate([
            'days' => 'nullable|integer|min:1|max:90',
            'project_search' => 'nullable|string|max:150',
            'project_status' => 'nullable|in:'.implode(',', array_keys($projectStates)),
            'application_kind' => 'nullable|in:student,graduate',
            'application_status' => 'nullable|in:pending,approved,rejected,all',
            'dispute_status' => 'nullable|in:open,in_review,resolved,all',
            'service_category' => 'nullable|string|max:80',
            'service_status' => 'nullable|in:active,inactive',
            'plan_audience' => 'nullable|in:company,freelancer',
        ]);
        $section = $request->route('section') ?? $request->query('section', 'overview');
        abort_unless(is_string($section) && in_array($section, ['overview', 'queues', 'applications', 'disputes', 'projects', 'moderation', 'reported-reviews', 'catalog', 'billing', 'marketplace-records'], true), 404);
        $days = (int) ($data['days'] ?? 30);
        if (in_array($section, ['overview', 'projects'], true) && WorkspaceFragment::defer($request)) {
            return view('marketplace.admin', ['section' => $section, 'days' => $days, 'deferWorkspace' => true]);
        }
        $payload = match ($section) {
            'overview' => $this->overview($days),
            'queues' => $this->projectList($data, $projectStates) + [
                'applications' => $this->applicationList('pending', null),
                'tickets' => $this->ticketList('unresolved'),
            ],
            'applications' => ['applications' => $this->applicationList($data['application_status'] ?? 'all', $data['application_kind'] ?? null)],
            'disputes' => ['tickets' => $this->ticketList($data['dispute_status'] ?? 'unresolved')],
            'projects' => $this->projectList($data, $projectStates),
            'catalog' => $this->catalog($data),
            'billing' => $this->billing($data, $settings),
            'moderation' => $this->moderation(),
            'reported-reviews' => $this->reportedReviews(),
            'marketplace-records' => ['marketplaceRecords' => $summary->totals(),
                'recentProjects' => Project::with(['proposal', 'client:id,full_name', 'freelancer:id,full_name'])->newestApproved()->limit(8)->get()],
        };

        if ($section === 'overview' && WorkspaceFragment::requested($request)) {
            return response()->view('marketplace.admin.overview', compact('section', 'days') + $payload)
                ->header('Cache-Control', 'private, no-store')->header('X-Ramza-Workspace', 'fragment');
        }
        if ($section === 'projects' && $request->header('X-Ramza-Search') === 'results') {
            return response()->view('marketplace.partials.projects-results', $payload)
                ->header('Cache-Control', 'private, no-store')->header('X-Ramza-Search', 'results');
        }

        if ($section === 'projects' && WorkspaceFragment::requested($request)) {
            return response()->view('marketplace.admin.project-data', compact('section', 'days') + $payload)
                ->header('Cache-Control', 'private, no-store')->header('X-Ramza-Workspace', 'fragment');
        }

        return view('marketplace.admin', compact('section', 'days') + $payload);
    }

    private function overview(int $days): array
    {
        $start = now()->startOfDay()->subDays($days - 1);
        $previous = $start->copy()->subDays($days);
        $metrics = $this->metrics($start, now()->addSecond());
        $comparison = $this->metrics($previous, $start);
        $metrics['Projects in escrow'] = Project::whereIn('status', ['in_progress', 'awaiting_final_payment', 'released', 'disputed'])->count();
        $metrics['Open disputes'] = Ticket::where('status', '!=', 'resolved')->count();
        $pending = Application::where('status', 'pending')
            ->selectRaw('COUNT(*) AS total, COUNT(CASE WHEN due_at <= ? THEN 1 END) AS due', [now()->addHours(48)])->toBase()->first();
        $metrics['Applications due within 48h'] = (int) $pending->due;
        $commission = Payment::where('kind', 'commission')->where('status', 'settled')->where('settled_at', '>=', $start)
            ->selectRaw('YEARWEEK(settled_at, 3) AS period, SUM(amount_cents) AS total')->groupBy('period')->orderBy('period')->pluck('total', 'period');
        $dwellStart = now()->startOfDay()->subDays(29);
        $dailyAverages = AnalyticsEvent::where('event', 'page_leave')->whereBetween('created_at', [$dwellStart, now()])
            ->whereNotNull('duration_ms')
            ->selectRaw('DATE(created_at) AS period, ROUND(AVG(duration_ms) / 1000, 1) AS total')->groupBy('period')->orderBy('period')->pluck('total', 'period');
        $dwell = collect(range(0, 29))->mapWithKeys(function ($offset) use ($dwellStart, $dailyAverages) {
            $date = $dwellStart->copy()->addDays($offset);

            return [$date->format('M j') => $dailyAverages->get($date->toDateString())];
        });
        $serviceShare = DB::table('projects')->join('proposals', 'projects.proposal_id', '=', 'proposals.id')->join('services', 'services.id', '=', 'proposals.service_id')
            ->where('proposals.created_at', '>=', $start)->groupBy('services.name')->selectRaw('services.name, COUNT(*) AS total')->pluck('total', 'name');
        $funnel = AnalyticsEvent::where('created_at', '>=', $start)->groupBy('event')->selectRaw('event, COUNT(*) AS total')->pluck('total', 'event');
        $weeklyTotals = collect();
        $lastWeek = now()->startOfWeek();
        for ($week = $start->copy()->startOfWeek(); $week->lte($lastWeek); $week->addWeek()) {
            $weeklyTotals->put($week->format('M j'), ($commission->get((int) $week->format('oW')) ?? 0) / 100);
        }


        $pendingApplications = (int) $pending->total;
        $openDisputes = $metrics['Open disputes'];
        $cases = AuditLog::whereIn('action',['review.reported','privacy.deletion_requested'])
            ->groupBy('action')->selectRaw('action, COUNT(*) AS total')->pluck('total','action');
        $reviewReportCount = (int) $cases->get('review.reported',0);
        $deletionRequestCount = (int) $cases->get('privacy.deletion_requested',0);

        return compact('metrics', 'comparison', 'weeklyTotals', 'dwell', 'serviceShare', 'funnel',
            'pendingApplications', 'openDisputes', 'reviewReportCount', 'deletionRequestCount');
    }

    private function applicationList(string $applicationStatus, ?string $kind): \Illuminate\Pagination\LengthAwarePaginator
    {
        return Application::when($applicationStatus !== 'all', fn ($query) => $query->where('status', $applicationStatus))
            ->when($kind, fn ($query, $kind) => $query->where('kind', $kind))
            ->latest('submitted_at')->orderByDesc('id')->paginate(10, pageName: 'applications');
    }

    private function ticketList(string $disputeStatus): \Illuminate\Pagination\LengthAwarePaginator
    {
        return Ticket::with('project.proposal')
            ->when($disputeStatus !== 'all', fn ($query) => $disputeStatus === 'unresolved'
                ? $query->where('status', '!=', 'resolved') : $query->where('status', $disputeStatus))
            ->latest('opened_at')->orderByDesc('id')->paginate(10, pageName: 'tickets');
    }

    private function projectList(array $data, array $projectStates): array
    {
        $projectSearch = trim($data['project_search'] ?? '');
        $projects = Project::with(['proposal', 'client', 'freelancer'])
            ->when($data['project_status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($projectSearch !== '', function ($query) use ($projectSearch) {
                $like = '%'.$projectSearch.'%';
                $query->where(fn ($matches) => $matches->where('id', $projectSearch)
                    ->orWhereHas('proposal', fn ($proposal) => $proposal->where('requirements', 'like', $like))
                    ->orWhereHas('client', fn ($user) => $user->where('full_name', 'like', $like))
                    ->orWhereHas('freelancer', fn ($user) => $user->where('full_name', 'like', $like)));
            })->newestApproved()->paginate(10, pageName: 'projects')->withQueryString();

        return compact('projects', 'projectSearch', 'projectStates');
    }

    private function catalog(array $data): array
    {
        $catalog = Service::whereNull('deleted_at');
        $serviceCategories = (clone $catalog)->orderBy('category')->distinct()->pluck('category');
        $services = $catalog->when($data['service_category'] ?? null, fn ($query, $category) => $query->where('category', $category))
            ->when($data['service_status'] ?? null, fn ($query, $status) => $query->where('is_active', $status === 'active'))
            ->orderBy('name')->orderBy('id')->paginate(9, pageName: 'services')->withQueryString();

        return compact('services', 'serviceCategories');
    }

    private function billing(array $data, MarketplaceSettings $settings): array
    {
        $plans = Plan::available()->when($data['plan_audience'] ?? null, fn ($query, $audience) => $query->where('audience', $audience))
            ->orderBy('name')->orderBy('id')->paginate(9, pageName: 'plans')->withQueryString();
        $fees = $settings->fees();

        return compact('plans', 'fees');
    }

    private function moderation(): array
    {
        $deletionRequests = AuditLog::with(['moderationDecision', 'actor:id,full_name,email'])
            ->where('action', 'privacy.deletion_requested')->latest('id')->paginate(10, pageName: 'deletions')->withQueryString();

        return compact('deletionRequests');
    }

    private function reportedReviews(): array
    {
        $reviewReports = AuditLog::with(['moderationDecision', 'actor:id,full_name'])
            ->where('action', 'review.reported')
            ->when(request()->boolean('pending'), fn ($query)=>$query->doesntHave('moderationDecision'))
            ->latest('id')->paginate(10, pageName: 'reviewReports')->withQueryString();
        $reportedReviews = Review::whereIn('id', $reviewReports->pluck('entity_id'))->get(['id', 'comment', 'comment_hidden_at'])->keyBy('id');

        return compact('reviewReports', 'reportedReviews');
    }

    public function service(Request $request, \App\Services\ServiceCatalogue $catalogue, ?Service $service = null)
    {
        $catalogue->save($request, $service);
        return back()->with('status', 'Service saved.');
    }

    public function plan(Request $request, ?Plan $plan = null)
    {
        $data = $request->validate(['code' => ['required','alpha_dash','max:40', \Illuminate\Validation\Rule::unique('plans')->ignore($plan?->id)],
            'name' => 'required|string|max:100', 'audience' => 'required|in:company,freelancer', 'price_cents' => 'required|integer|min:0|max:1000000',
            'boost_weight' => 'required|integer|min:0|max:10', 'gives_badge' => 'nullable|boolean']);
        DB::transaction(function () use ($plan, $data, $request) {
            $model = $plan?->exists ? Plan::available()->lockForUpdate()->findOrFail($plan->id) : new Plan;
            app(\App\Services\PlanEditor::class)->save($model, $request, $data);
        });

        return back()->with('status', 'Plan saved.');
    }

    public function deleteService(Request $request, Service $service, \App\Services\ServiceCatalogue $catalogue)
    {
        $request->validate(['confirmation' => 'accepted']);
        $catalogue->hide($service);

        return redirect()->route('admin.section', 'catalog')->with('status', 'Service deleted.');
    }

    public function deletePlan(Request $request, Plan $plan)
    {
        $request->validate(['confirmation' => 'accepted']);
        DB::transaction(function () use ($plan) {
            $current = Plan::available()->lockForUpdate()->findOrFail($plan->id);
            if (app(\App\Services\PlanEditor::class)->hasSubscribers($current)) {
                throw \Illuminate\Validation\ValidationException::withMessages(['plan' => 'A plan with subscribers cannot be deleted.']);
            }
            $current->update(['deleted_at' => now()]);
        });

        return redirect()->route('admin.section', 'billing')->with('status', 'Plan deleted.');
    }

    public function fees(Request $request, MarketplaceSettings $settings, MarketplaceEvents $events)
    {
        $data = $request->validate(['client_fee_bps' => 'required|integer|between:0,10000', 'freelancer_fee_bps' => 'required|integer|between:0,10000']);
        $settings->setFees($data);
        $events->record($request->user()->id, 'commission.updated', 'settings', 'commission', $data);

        return back()->with('status', 'Commission settings saved.');
    }

    private function metrics($start, $end): array
    {
        $period = DB::table('analytics_events')->where('created_at', '>=', $start)->where('created_at', '<', $end);
        // Join each visitor once. Anonymous visits still contribute to dwell time.
        $visitors = (clone $period)->whereNotNull('user_id')->distinct()->select('user_id');
        $events = DB::query()->fromSub($visitors, 'visitors')
            ->leftJoin('client_profiles', 'client_profiles.user_id', '=', 'visitors.user_id')
            ->selectRaw('COUNT(*) AS active_users, COUNT(client_profiles.user_id) AS active_clients')
            ->selectSub($period->where('event', 'page_leave')->selectRaw('AVG(duration_ms)'), 'dwell_ms')
            ->first();
        $payments = DB::table('payments')->where('settled_at', '>=', $start)->where('settled_at', '<', $end)->where('status', 'settled')
            ->selectRaw("SUM(CASE WHEN kind = 'commission' THEN amount_cents ELSE 0 END) AS commission,
                SUM(CASE WHEN kind IN ('deposit', 'final') THEN amount_cents ELSE 0 END) AS volume")->first();
        $tickets = DB::table('tickets')->where('opened_at', '>=', $start)->where('opened_at', '<', $end)
            ->selectRaw('COUNT(*) AS opened, AVG(TIMESTAMPDIFF(MINUTE, opened_at, resolved_at)) AS resolution_minutes')->first();
        $applications = DB::table('applications')->where('submitted_at', '>=', $start)->where('submitted_at', '<', $end)
            ->selectRaw('COUNT(*) AS submitted, SUM(CASE WHEN decided_at <= due_at THEN 1 ELSE 0 END) AS within_sla')->first();

        return [
            'Average dwell time (seconds)' => round((float) $events->dwell_ms / 1000, 1),
            'Active users' => (int) $events->active_users,
            'Active client companies' => (int) $events->active_clients,
            'Commission (USD)' => (int) $payments->commission / 100,
            'Gross payment volume (USD)' => (int) $payments->volume / 100,
            'Disputes opened' => (int) $tickets->opened,
            'Average dispute resolution (hours)' => round((float) $tickets->resolution_minutes / 60, 1),
            'Applications submitted' => (int) $applications->submitted,
            'Decisions within SLA' => (int) $applications->within_sla,
        ];
    }
}
