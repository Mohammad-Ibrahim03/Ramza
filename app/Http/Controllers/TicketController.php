<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Message;
use App\Models\MarketplaceNotification;
use Illuminate\Validation\Rule;
use App\Models\Payment;
use App\Models\Project;
use App\Models\Service;
use App\Models\Ticket;
use App\Services\MarketplaceEvents;
use App\Services\PaymentLedger;
use App\Services\ProjectWorkflow;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TicketController extends Controller
{
    public function store(Request $request, Project $project, ProjectWorkflow $workflow)
    {
        $data = $request->validate(['reason' => 'required|string|max:5000', 'category' => 'sometimes|in:scope,nonpayment']);
        $workflow->dispute($project->id, $request->user()->id, $data['reason'], $data['category'] ?? 'scope');

        return redirect()->route('tickets.show', Ticket::where('project_id', $project->id)->firstOrFail())
            ->with('status', 'Support ticket opened.');
    }

    public function show(Request $request, Ticket $ticket, PaymentLedger $ledger)
    {
        $project = $this->authorizeTicket($request, $ticket);
        $project->load('proposal.invoice');
        $participants = \App\Models\User::whereKey([$project->client_id, $project->freelancer_id])->get()->keyBy('id');
        $project->setRelation('client', $participants->get($project->client_id));
        $project->setRelation('freelancer', $participants->get($project->freelancer_id));
        $proposal = $project->proposal;
        $invoice = $proposal->invoice;
        abort_unless($invoice, 404);
        $service = Service::whereKey($proposal->service_id)->value('name');
        $payments = Payment::where('project_id', $project->id)->whereIn('kind', ['deposit', 'final', 'refund'])
            ->latest('created_at')->paginate(10, ['*'], 'payments_page')->withQueryString();
        $staff = $request->routeIs('admin.support.show');
        $party = $staff ? $ticket->opened_by : $request->user()->id;
        $side = $party === $project->client_id ? 'client' : 'freelancer';
        if ($staff) {
            $side = $request->query('side', $side);
            abort_unless(in_array($side, ['client', 'freelancer'], true), 404);
        }

        $thread = Message::where('ticket_id', $ticket->id)->with('sender')->latest('id');
        // Pre-split replies were visible to both parties. Never guess a recipient.
        $hasHistory = (clone $thread)->whereNull('ticket_side')->exists();
        $archiveMode = $hasHistory && $request->boolean('history');
        $thread->where('ticket_side', $archiveMode ? null : $side);
        $messages = (clone $thread)->paginate(30, ['*'], 'messages_page')->withQueryString();
        $pending = MarketplaceNotification::where('user_id', $request->user()->id)
            ->whereNull('read_at')->where('type', 'support.reply')->where('payload->ticket_id', $ticket->id);
        if (!$archiveMode && $messages->count()) {
            (clone $pending)->where('payload->side', $side)
                ->whereIn('payload->message_id', $messages->pluck('id')->map(fn ($id) => (string) $id))
                ->update(['read_at' => now()]);
        }
        $unread = $staff ? $pending->pluck('payload')->countBy(fn ($item) => $item['side'] ?? 'history') : [];
        $held = $ledger->held($project);

        $data = compact('side', 'unread', 'hasHistory', 'archiveMode', 'ticket', 'project', 'proposal', 'invoice', 'service', 'participants', 'payments', 'messages', 'held');
        $data['resumed'] = $ticket->wasResumed();
        $data['opening'] = $ticket->latestOpening();
        $data['settlement'] = AuditLog::where('entity', 'ticket')->where('entity_id', $ticket->id)
            ->where('action', 'ticket.settled')->latest('id')->first();
        if ($request->routeIs('admin.support.show')) {
            $data['stripePaid'] = $ledger->hasStripePayment($project);
            $archive = AuditLog::where('action', 'ticket.archived')->where('entity', 'ticket')
                ->selectRaw("COUNT(CASE WHEN JSON_UNQUOTE(JSON_EXTRACT(details, '$.against')) = ? THEN 1 END) AS client_received", [$project->client_id])
                ->selectRaw("COUNT(CASE WHEN JSON_UNQUOTE(JSON_EXTRACT(details, '$.against')) = ? THEN 1 END) AS freelancer_received", [$project->freelancer_id])
                ->selectRaw('COUNT(CASE WHEN actor_id = ? THEN 1 END) AS client_filed', [$project->client_id])
                ->selectRaw('COUNT(CASE WHEN actor_id = ? THEN 1 END) AS freelancer_filed', [$project->freelancer_id])
                ->toBase()->first();
            $data['history'] = [
                'Client' => $this->participantHistory($project->client_id, $archive->client_filed, $archive->client_received),
                'Freelancer' => $this->participantHistory($project->freelancer_id, $archive->freelancer_filed, $archive->freelancer_received),
            ];
            // Load both pages together without dropping reports that appear on both sides.
            $reports = $data['history']['Client']->reports->getCollection()
                ->concat($data['history']['Freelancer']->reports->getCollection());
            $reports->load(['actor:id,full_name', 'moderationDecision']);
            $data['deliveryRecords'] = \App\Models\Deliverable::where('project_id', $project->id)->count();
            $data['caseHighlights'] = $messages->onFirstPage()
                ? $messages->getCollection()->take(3)
                : (clone $thread)->whereNotNull('body')->limit(3)->get();
            return view('marketplace.admin', ['section' => 'support-ticket', 'days' => 30, ...$data]);
        }

        return view('marketplace.ticket', $data);
    }

    public function message(Request $request, Ticket $ticket, MarketplaceEvents $events)
    {
        $project = $this->authorizeTicket($request, $ticket);
        $staff = $request->routeIs('admin.support.message');
        $sender = $request->user()->id;
        abort_if($staff && $request->user()->role !== 'support', 403);
        $data = $request->validate([
            'body' => 'required|string|max:5000',
            'side' => $staff ? 'required|in:client,freelancer' : 'prohibited',
        ]);
        $side = $staff ? $data['side'] : ($sender === $project->client_id ? 'client' : 'freelancer');
        DB::transaction(function () use ($project, $ticket, $sender, $data, $events, $side, $staff) {
            $ticket = Ticket::lockForUpdate()->findOrFail($ticket->id);
            abort_if($ticket->status === 'resolved', 403);
            $message = Message::create([
                'ticket_id' => $ticket->id, 'sender_id' => $sender,
                'ticket_side' => $side, 'body' => $data['body'],
            ]);
            $payload = [
                'ticket_id' => $ticket->id, 'title' => $project->proposal->displayTitle(),
                'side' => $side, 'message_id' => (string) $message->id,
            ];
            if ($staff) {
                $recipient = $side === 'client' ? $project->client_id : $project->freelancer_id;
                $events->notify($recipient, 'support.reply', $payload);
            } else {
                $events->notifySupport('support.reply', $payload);
            }
        });

        $url = $staff ? route('admin.support.show', [$ticket, 'side' => $side]) : route('tickets.show', $ticket);
        return redirect()->to($url.'#support-conversation')->with('status', 'Private message sent.');
    }

    public function resolve(Request $request, Ticket $ticket, ProjectWorkflow $workflow)
    {
        $amount = ['exclude_unless:decision,close', 'required', 'numeric', 'between:0,2000000', 'regex:/\A[0-9]{1,7}(?:\.[0-9]{1,2})?\z/'];
        $data = $request->validate([
            'decision' => 'required|in:resume,close',
            'revision' => 'required|integer|min:0',
            'responsibility' => ['exclude_unless:decision,close', 'required', Rule::in(array_keys(ProjectWorkflow::RESPONSIBILITY))],
            'payout_usd' => $amount, 'refund_usd' => $amount, 'commission_usd' => $amount,
        ]);
        $toCents = static function (string $dollars): int {
            [$whole, $fraction] = array_pad(explode('.', $dollars, 2), 2, '');
            return (int) $whole * 100 + (int) str_pad($fraction, 2, '0');
        };
        $workflow->resolve($ticket->project_id, $request->user()->id,
            $data['decision'], $data['responsibility'] ?? 'none', (int) $data['revision'],
            $toCents($data['payout_usd'] ?? '0'), $toCents($data['refund_usd'] ?? '0'), $toCents($data['commission_usd'] ?? '0'));

        return back()->with('status', 'Support ticket resolved.');
    }

    private function participantHistory(string $userId, int $filed, int $received): object
    {
        $stats = Project::forParticipant($userId)
            ->leftJoin('tickets', 'tickets.project_id', '=', 'projects.id')
            ->selectRaw('COUNT(*) AS projects_count')
            ->selectRaw('COUNT(CASE WHEN tickets.opened_by = ? THEN 1 END) AS filed', [$userId])
            ->selectRaw('COUNT(CASE WHEN tickets.opened_by <> ? AND tickets.opened_by IN
                (projects.client_id, projects.freelancer_id) THEN 1 END) AS received', [$userId])
            ->toBase()->first();

        $stats->filed += $filed;
        $stats->received += $received;

        $reports = AuditLog::where('audit_logs.action', 'review.reported')
            ->where('audit_logs.entity', 'review')
            ->leftJoin('reviews', 'reviews.id', '=', 'audit_logs.entity_id')
            ->where(fn ($query) => $query->where('audit_logs.actor_id', $userId)->orWhere('reviews.reviewer_id', $userId));
        $counts = (clone $reports)->leftJoin('moderation_decisions as md', 'md.audit_log_id', '=', 'audit_logs.id')
            ->selectRaw('COUNT(DISTINCT CASE WHEN audit_logs.actor_id = ? THEN audit_logs.entity_id END) AS reported', [$userId])
            ->selectRaw('COUNT(DISTINCT CASE WHEN reviews.reviewer_id = ? THEN reviews.id END) AS flagged', [$userId])
            ->selectRaw("COUNT(CASE WHEN md.decision = 'hide_comment' THEN 1 END) AS upheld")
            ->selectRaw("COUNT(CASE WHEN md.decision = 'dismissed' THEN 1 END) AS dismissed")
            ->selectRaw("COUNT(CASE WHEN md.decision = 'restore_comment' THEN 1 END) AS restored")
            ->selectRaw('COUNT(CASE WHEN md.decision IS NULL THEN 1 END) AS pending')->toBase()->first();
        $stats->reports = $reports->leftJoin('users as authors', 'authors.id', '=', 'reviews.reviewer_id')
            ->latest('audit_logs.id')
            ->paginate(6, ['audit_logs.*', 'authors.full_name as author_name', 'reviews.project_id'], 'reports_'.$userId);
        return (object) array_merge((array) $stats, (array) $counts);
    }

    private function authorizeTicket(Request $request, Ticket $ticket): Project
    {
        $user = $request->user();
        $project = $ticket->project()->when(
            !$request->routeIs('admin.support.*'),
            fn ($query) => $query->forParticipant($user->id),
        )->first();
        abort_unless($project, 403);

        return $project;
    }
}
