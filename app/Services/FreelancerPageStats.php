<?php

namespace App\Services;

use App\Models\{Conversation, JobApplication, MarketplaceNotification, PortfolioItem, Project, Ticket};
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class FreelancerPageStats
{
    public function forPage(string $route, string $freelancer, array $data): array
    {
        $project = $data['project'];
        $proposal = $data['proposal'];
        $ticket = $data['ticket'];

        return match ($route) {
            'home' => $this->projectCounts($data['overviewCounts']),
            'workspace.projects' => $this->projectCounts($data['counts']),
            'calendar.index' => [
                ['Deadlines this month', $data['counts']->sum(), 'calendar'],
                ['Deadlines this week', $data['agenda']->total(), 'clock'],
                ['Overdue projects', $data['overdue'], 'shield'],
            ],
            'portfolio.edit', 'portfolio.create' => $this->portfolio($freelancer),
            'conversations.index', 'conversations.show' => [
                ['Conversations', Conversation::where('freelancer_id', $freelancer)->count(), 'message'],
                ['Unread conversations', $data['unreadByThread']->count(), 'bell'],
                ...($route === 'conversations.show' ? [['Messages in this thread', $data['messages']->total(), 'catalog']] : []),
            ],
            'jobs.index', 'jobs.show' => [
                ...($route === 'jobs.index' ? [['Matching openings', $data['jobs']->total(), 'workspace']] : []),
                ['My applications', JobApplication::where('freelancer_id', $freelancer)->count(), 'checklist'],
                ...($route === 'jobs.show' ? [['Application status', $data['hasApplied'] ? 'Submitted' : 'Not submitted', 'profile']] : []),
            ],
            'subscriptions.index' => [
                ['Available plans', $data['plans']->total(), 'billing'],
                ['Current plan', $data['currentPlan']?->name ?? 'None', 'checklist'],
                ['Membership status', $data['subscription'] ? Str::headline($data['subscription']->status) : 'Not subscribed', 'shield'],
            ],
            'subscriptions.review' => [
                ['New plan', $data['plan']->name, 'checklist'],
                ['Due today', strtoupper($data['quote']['currency']).' '.number_format($data['quote']['amount_due'] / 100, 2), 'billing'],
                ['Monthly renewal', $data['plan']->currency.' '.number_format($data['quote']['price_cents'] / 100, 2), 'calendar'],
            ],
            'support.index' => $this->support($freelancer),
            'tickets.show' => [
                ['Ticket status', Str::headline($ticket->status), 'shield'],
                ['Support messages', $data['messages']->total(), 'message'],
                ['Held balance (USD)', '$'.number_format($data['held'] / 100, 2), 'billing'],
            ],
            'projects.show' => [
                ['Project status', Project::STATUS_LABELS[$project->status] ?? Str::headline($project->status), 'workspace'],
                ['Delivery versions', $data['files']->count(), 'catalog'],
                ['Payment records', $data['payments']->total(), 'billing'],
            ],
            'proposals.show' => [
                ['Proposal status', Str::headline($proposal->status), 'workspace'],
                ['Quoted price (USD)', '$'.number_format($proposal->price_cents / 100, 2), 'billing'],
                ['Scope items', count($proposal->requirements ?? []), 'checklist'],
            ],
            'notifications.index' => $this->notifications($freelancer, $data['unread']),
            'account.show' => [
                ['Account status', $data['account']->is_active ? 'Active' : 'Inactive', 'profile'],
                ['Email verification', $data['account']->email_verified_at ? 'Verified' : 'Not verified', 'shield'],
                ['Time zone', $data['account']->timezone ?: 'Default', 'clock'],
            ],
            'account-data.show' => [
                ['Deletion request', $data['latest'] ? ($data['latest']->moderationDecision?->label() ?? 'Pending') : 'None', 'shield'],
            ],
            default => [],
        };
    }

    private function projectCounts($counts): array
    {
        return [
            ['Projects', $counts->sum(), 'workspace'],
            ['In progress', (int) $counts->get('in_progress', 0), 'clock'],
            ['Completed', (int) $counts->get('completed', 0), 'checklist'],
            ['Disputed', (int) $counts->get('disputed', 0), 'shield'],
        ];
    }

    private function portfolio(string $freelancer): array
    {
        $items = PortfolioItem::where('freelancer_id', $freelancer);
        $total = (clone $items)->count();
        $public = $items->where('is_public', true)->count();
        return [
            ['Portfolio items', $total, 'catalog'], ['Public work', $public, 'eye'],
            ['Private work', $total - $public, 'shield'],
            ['Service offers', DB::table('freelancer_services')->where('freelancer_id', $freelancer)->count(), 'workspace'],
        ];
    }

    private function support(string $freelancer): array
    {
        $counts = Ticket::whereIn('project_id', Project::where('freelancer_id', $freelancer)->select('id'))
            ->groupBy('status')->selectRaw('status, COUNT(*) AS total')->pluck('total', 'status');
        return [
            ['Support tickets', $counts->sum(), 'shield'], ['Open', (int) $counts->get('open', 0), 'message'],
            ['In review', (int) $counts->get('in_review', 0), 'clock'], ['Resolved', (int) $counts->get('resolved', 0), 'checklist'],
        ];
    }

    private function notifications(string $freelancer, int $unread): array
    {
        $total = MarketplaceNotification::where('user_id', $freelancer)->count();
        return [['Notifications', $total, 'bell'], ['Unread', $unread, 'message'], ['Read', max(0, $total - $unread), 'checklist']];
    }
}
