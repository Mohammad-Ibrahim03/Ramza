<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\Ticket;
use Illuminate\Http\Request;

class SupportController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $filters = $request->validate(['project' => 'nullable|uuid', 'ticket_status' => 'nullable|in:open,in_review,resolved']);
        $ownsProject = Project::forParticipant($user->id);
        $projectId = $filters['project'] ?? null;
        $project = $projectId ? (clone $ownsProject)->with('proposal')->findOrFail($projectId) : null;
        $tickets = $this->ticketList($filters['ticket_status'] ?? null)
            ->whereIn('project_id', $ownsProject->select('id'))
            ->when($project, fn ($query) => $query->where('project_id', $project->id))
            ->paginate(12)->withQueryString();
        $ticket = $project ? Ticket::where('project_id', $project->id)->first() : null;
        $canOpen = $project?->canDispute();

        return view('marketplace.support', compact('tickets', 'project', 'ticket', 'canOpen'));
    }

    public function adminIndex(Request $request)
    {
        $status = $request->validate(['ticket_status' => 'nullable|in:open,in_review,resolved'])['ticket_status'] ?? null;
        $query = $this->ticketList($status);
        if ($request->filled('proposal')) {
            $proposal = $request->query('proposal');
            if (is_string($proposal) && \Illuminate\Support\Str::isUuid(trim($proposal))) {
                $query->whereHas('project', fn ($project) => $project->where('proposal_id', trim($proposal)));
            } else {
                $query->whereRaw('1 = 0');
            }
        }
        $workload = [];
        if ($request->user()->role === 'support') {
            $query->reorder()->orderByRaw("status = 'resolved'")->orderBy('resolve_by')->orderBy('id');
            $pending = Ticket::where('status','!=','resolved');
            $workload = [
                ['Open disputes', (clone $pending)->count(), 'disputes'],
                ['Due within 4h or overdue', $pending->where('resolve_by','<=',now()->addHours(4))->count(), 'support'],
                ['Pending applications', \App\Models\Application::where('status','pending')->count(), 'applications'],
                ['Unresolved reports', \App\Models\AuditLog::where('action','review.reported')->doesntHave('moderationDecision')->count(), 'reported-reviews'],
            ];
        }
        $tickets = $query->paginate(12)->withQueryString();

        return view('marketplace.admin', ['section' => 'support', 'workload'=>$workload, 'days' => 30, 'tickets' => $tickets, 'project' => null]);
    }

    private function ticketList(?string $status): \Illuminate\Database\Eloquent\Builder
    {
        return Ticket::with(['project.proposal', 'project.client', 'project.freelancer'])
            ->when($status, fn ($query, $value) => $query->where('status', $value))
            ->latest('opened_at')->orderBy('id');
    }
}
