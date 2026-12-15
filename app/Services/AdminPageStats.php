<?php

namespace App\Services;

use App\Models\{Application, AuditLog, LandingAd, Plan, Project, Service, Ticket, User};
use Illuminate\Database\Eloquent\Builder;

class AdminPageStats
{
    public function forPage(string $section, array $context = []): array
    {
        $project = $context['project'] ?? null;
        $ticket = $context['ticket'] ?? null;
        $user = $context['user'] ?? null;
        $application = $context['application'] ?? null;

        return match ($section) {
            'applications' => $this->byStatus(Application::query(), 'Applications', [
                'pending' => ['Pending review', 'clock'], 'approved' => ['Approved', 'checklist'], 'rejected' => ['Rejected', 'shield'],
            ], 'profile'),
            'disputes', 'support' => $this->byStatus(Ticket::query(), 'Support tickets', [
                'open' => ['Open', 'message'], 'in_review' => ['In review', 'clock'], 'resolved' => ['Resolved', 'checklist'],
            ], 'shield'),
            'jobs' => $this->jobCounts(),
            'projects' => $this->projectCounts(Project::query()),
            'queues' => [
                ['Pending applications', Application::where('status', 'pending')->count(), 'profile'],
                ['Unresolved tickets', Ticket::where('status', '!=', 'resolved')->count(), 'shield'],
                ['Projects', Project::count(), 'workspace'],
            ],
            'moderation' => $this->moderation('privacy.deletion_requested', [
                'retention_review' => ['Retention review', 'shield'], 'deleted' => ['Accounts deleted', 'checklist'],
            ]),
            'reported-reviews' => $this->moderation('review.reported', [
                'hide_comment' => ['Comments hidden', 'shield'], 'dismissed' => ['Dismissed', 'checklist'],
            ]),
            'catalog' => [
                ['Services', Service::whereNull('deleted_at')->count(), 'catalog'],
                ['Active services', Service::whereNull('deleted_at')->where('is_active', true)->count(), 'checklist'],
                ['Categories', Service::whereNull('deleted_at')->distinct()->count('category'), 'overview'],
            ],
            'billing' => [
                ['Available plans', Plan::available()->count(), 'billing'],
                ['Company plans', Plan::available()->where('audience', 'company')->count(), 'workspace'],
                ['Freelancer plans', Plan::available()->where('audience', 'freelancer')->count(), 'profile'],
            ],
            'ads' => $this->ads(),
            'notifications' => [
                ['Notifications', $context['notificationTotal'] ?? 0, 'bell'],
                ['Unread', $context['unread'] ?? 0, 'message'],
                ['Read', ($context['notificationTotal'] ?? 0) - ($context['unread'] ?? 0), 'checklist'],
            ],
            'users' => $user?->exists
                ? [['Account status', $user->is_active ? 'Active' : 'Inactive', 'profile'], ...$this->projectCounts(Project::forParticipant($user->id))]
                : [
                    ['Accounts', User::count(), 'profile'], ['Active accounts', User::where('is_active', true)->count(), 'checklist'],
                    ['Clients', User::where('role', 'client')->count(), 'workspace'], ['Freelancers', User::where('role', 'freelancer')->count(), 'catalog'],
                ],
            'project-detail' => [
                ['Project status', Project::STATUS_LABELS[$project->status] ?? ucfirst($project->status), 'workspace'],
                ['Delivery versions', $context['deliverables']->total(), 'catalog'],
                ['Payment records', $context['payments']->total(), 'billing'],
            ],
            'support-ticket' => [
                ['Ticket status', \Illuminate\Support\Str::headline($ticket->status), 'shield'],
                ['Delivery versions', $context['deliveryRecords'], 'catalog'],
                ['Held balance (USD)', '$'.number_format($context['held'] / 100, 2), 'billing'],
            ],
            'application-review' => [
                ['Application status', ucfirst($application->status), 'profile'],
                ['Uploaded documents', count($application->documents ?? []) + (int) (bool) $application->cv_url, 'catalog'],
                ['Linked account', $application->user_id ? 'Yes' : 'No', 'checklist'],
            ],
            default => [],
        };
    }

    private function byStatus(Builder $query, string $label, array $labels, string $icon): array
    {
        $counts = $query->groupBy('status')->selectRaw('status, COUNT(*) AS total')->pluck('total', 'status');
        $stats = [[$label, $counts->sum(), $icon]];
        foreach ($labels as $status => [$name, $symbol]) {
            $stats[] = [$name, (int) $counts->get($status, 0), $symbol];
        }

        return $stats;
    }

    private function jobCounts(): array
    {
        $counts = \App\Models\JobOpening::withTrashed()
            ->selectRaw('COUNT(*) AS total, COUNT(deleted_at) AS removed')->first();
        $active = \App\Models\JobOpening::query();
        return [
            ['Open jobs', $counts->total - $counts->removed, 'briefcase'],
            ['Awaiting applicants', $active->doesntHave('applications')->count(), 'clock'],
            ['Applications to open jobs', \App\Models\JobApplication::whereIn('job_opening_id', \App\Models\JobOpening::select('id'))->count(), 'profile'],
            ['Removed jobs', $counts->removed, 'catalog'],
        ];
    }

    private function projectCounts(Builder $projects): array
    {
        return $this->byStatus($projects, 'Projects', [
            'in_progress' => ['In progress', 'clock'], 'completed' => ['Completed', 'checklist'],
            'disputed' => ['Disputed', 'shield'],
        ], 'workspace');
    }

    private function moderation(string $action, array $labels): array
    {
        $cases = AuditLog::where('action', $action);
        $counts = (clone $cases)->join('moderation_decisions', 'moderation_decisions.audit_log_id', '=', 'audit_logs.id')
            ->groupBy('decision')->selectRaw('decision, COUNT(*) AS total')->pluck('total', 'decision');
        $total = $cases->count();
        $stats = [['Total cases', $total, 'catalog'], ['Awaiting decision', $total - $counts->sum(), 'clock']];
        foreach ($labels as $decision => [$label, $icon]) {
            $stats[] = [$label, (int) $counts->get($decision, 0), $icon];
        }

        return $stats;
    }

    private function ads(): array
    {
        $totals = LandingAd::query()->selectRaw('COALESCE(SUM(impression_count), 0) AS views, COALESCE(SUM(click_count), 0) AS clicks')
            ->first();
        return [
            ['Live ads', LandingAd::live()->count(), 'checklist'],
            ['Scheduled ads', LandingAd::where('starts_at', '>', now())->count(), 'clock'],
            ['Counted views', (int) $totals->views, 'eye'],
            ['Clicks', (int) $totals->clicks, 'pointer'],
        ];
    }
}
