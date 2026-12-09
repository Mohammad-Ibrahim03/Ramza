<?php

namespace App\Http\Controllers;

use App\Models\Message;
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
        $data = $request->validate(['reason' => 'required|string|max:5000']);
        $workflow->dispute($project->id, $request->user()->id, $data['reason']);

        return redirect()->route('tickets.show', Ticket::where('project_id', $project->id)->firstOrFail())
            ->with('status', 'Support ticket opened.');
    }

    public function show(Request $request, Ticket $ticket, PaymentLedger $ledger)
    {
        $project = $this->authorizeTicket($request, $ticket);
        $project->load(['proposal.invoice', 'client', 'freelancer']);
        $proposal = $project->proposal;
        $invoice = $proposal->invoice;
        abort_unless($invoice, 404);
        $service = Service::whereKey($proposal->service_id)->value('name');
        $participants = collect([$project->client, $project->freelancer])->keyBy('id');
        $payments = Payment::where('project_id', $project->id)->whereIn('kind', ['deposit', 'final', 'refund'])
            ->latest('created_at')->paginate(10, ['*'], 'payments_page')->withQueryString();
        $messages = Message::with('sender')->where('ticket_id', $ticket->id)
            ->latest('id')->paginate(30, ['*'], 'messages_page')->withQueryString();
        $held = $ledger->held($project);

        $data = compact('ticket', 'project', 'proposal', 'invoice', 'service', 'participants', 'payments', 'messages', 'held');
        if ($request->routeIs('admin.support.show')) {
            $data['deliveryRecords'] = \App\Models\Deliverable::where('project_id', $project->id)->count();
            $data['caseHighlights'] = Message::where('ticket_id', $ticket->id)->whereNotNull('body')
                ->with('sender')->latest('id')->limit(3)->get();
            return view('marketplace.admin', ['section' => 'support-ticket', 'days' => 30, ...$data]);
        }

        return view('marketplace.ticket', $data);
    }

    public function message(Request $request, Ticket $ticket, MarketplaceEvents $events)
    {
        $project = $this->authorizeTicket($request, $ticket);
        $data = $request->validate(['body' => 'required|string|max:5000']);
        $sender = $request->user()->id;
        DB::transaction(function () use ($project, $ticket, $sender, $data, $events) {
            $ticket = Ticket::lockForUpdate()->findOrFail($ticket->id);
            abort_if($ticket->status === 'resolved', 403);
            Message::create(['ticket_id' => $ticket->id, 'sender_id' => $sender, ...$data]);

            foreach ([$project->client_id, $project->freelancer_id] as $participant) {
                if ($participant !== $sender) {
                    $events->notify($participant, 'support.reply', ['ticket_id' => $ticket->id, 'title' => $project->proposal->displayTitle()]);
                }
            }
        });

        $route = $request->routeIs('admin.support.message') ? 'admin.support.show' : 'tickets.show';

        return redirect()->to(route($route, $ticket).'#support-conversation')->with('status', 'Message sent to support.');
    }

    public function resolve(Request $request, Ticket $ticket, ProjectWorkflow $workflow)
    {
        $amount = ['required', 'numeric', 'between:0,2000000', 'regex:/\A[0-9]{1,7}(?:\.[0-9]{1,2})?\z/'];
        $data = $request->validate(['payout_usd' => $amount, 'refund_usd' => $amount, 'commission_usd' => $amount]);
        $toCents = static function (string $dollars): int {
            [$whole, $fraction] = array_pad(explode('.', $dollars, 2), 2, '');
            return (int) $whole * 100 + (int) str_pad($fraction, 2, '0');
        };
        $workflow->resolve($ticket->project_id, $request->user()->id,
            $toCents($data['payout_usd']), $toCents($data['refund_usd']), $toCents($data['commission_usd']));

        return back()->with('status', 'Support ticket resolved.');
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
