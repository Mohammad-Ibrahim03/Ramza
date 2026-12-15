<?php

namespace App\Console\Commands;

use App\Models\Application;
use App\Models\Project;
use App\Models\Subscription;
use App\Models\Ticket;
use App\Models\User;
use App\Services\MarketplaceEvents;
use App\Services\ProjectWorkflow;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

class MarketplaceMaintenance extends Command
{
    protected $signature = 'marketplace:maintain';
    protected $description = 'Process payouts, subscription expiry, and marketplace deadlines';

    public function handle(ProjectWorkflow $workflow, MarketplaceEvents $events): int
    {
        Subscription::where('status', 'active')->where('current_period_end', '<=', now())->update(['status' => 'expired']);
        Project::where('status', 'released')->where('objection_ends_at', '<=', now())->chunkById(100,
            fn ($projects) => $projects->each(fn ($project) => $workflow->expireObjection($project->id)));
        $admins = User::where('role', 'support')->where('is_active', true)->pluck('id');
        Application::where('status', 'pending')->where('due_at', '<=', now())->chunkById(100, function ($applications) use ($admins, $events) {
            foreach ($applications as $application) {
                $this->remind($events, $admins, 'application.overdue', $application->id);
            }
        });
        Ticket::where('status', '!=', 'resolved')->where('resolve_by', '<=', now()->addHours(4))->chunkById(100, function ($tickets) use ($admins, $events) {
            foreach ($tickets as $ticket) {
                $this->remind($events, $admins, $ticket->resolve_by->isPast() ? 'ticket.overdue' : 'ticket.due_soon', $ticket->id);
            }
        });
        Project::where('status', 'in_progress')->where('deadline_at', '<=', now()->addHours(24))->chunkById(100, function ($projects) use ($events) {
            foreach ($projects as $project) {
                $this->remind($events, [$project->freelancer_id], $project->deadline_at->isPast() ? 'delivery.overdue' : 'delivery.due_soon', $project->id);
            }
        });

        return self::SUCCESS;
    }

    private function remind(MarketplaceEvents $events, iterable $users, string $type, string $id): void
    {
        foreach ($users as $user) {
            if (Cache::add("reminder:$type:$id:$user", true, now()->addDays(7))) {
                $events->notify($user, $type, ['id' => $id]);
            }
        }
    }
}
