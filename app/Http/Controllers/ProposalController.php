<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use App\Models\ClientProfile;
use App\Models\Invoice;
use App\Models\Project;
use App\Models\Proposal;
use App\Models\Service;
use App\Services\AgreementPdf;
use App\Services\MarketplaceEvents;
use App\Services\ScopePricing;
use App\Services\ChatScope;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\Request;

class ProposalController extends Controller
{
    public function store(Request $request, Conversation $conversation, ScopePricing $pricing)
    {
        abort_unless($request->user()->id === $conversation->freelancer_id, 403);
        $englishScript = 'not_regex:/[^\p{Latin}\p{Common}\p{Inherited}]/u';
        $data = $request->validate([
            'title' => ['nullable', 'string', 'max:150', $englishScript],
            'requirements' => ['required', 'string', 'max:10000', $englishScript],
            'scope' => 'nullable|string|max:36',
            'service_id' => 'required|integer|exists:services,id',
            'price_cents' => 'required|integer|min:1|max:100000000',
            'deadline_at' => 'required|date',
        ], ['title.not_regex' => 'Write the proposal title in English.', 'requirements.not_regex' => 'Write the proposal requirements in English.']);
        $deadline = \App\Support\LocalTime::fromInput($request, 'deadline_at', $data['deadline_at']);
        if (!$deadline->isFuture()) {
            throw ValidationException::withMessages(['deadline_at' => 'Choose a deadline in the future.']);
        }
        $service = Service::where('is_active', true)->findOrFail($data['service_id']);
        $minimum = $pricing->minimum($service, ScopePricing::quantities($data['requirements']));
        if ($data['price_cents'] < $minimum) {
            throw ValidationException::withMessages(['price_cents' => 'The scope minimum is $'.number_format($minimum / 100, 2).'.']);
        }
        $requirements = collect(preg_split('/\R/u', $data['requirements']))->map('trim')
            ->filter(fn (string $task) => $task !== '')->values()
            ->map(fn (string $task) => ['task' => $task])->all();
        if (!$requirements) {
            throw ValidationException::withMessages(['requirements' => 'Describe at least one deliverable.']);
        }
        $requirements[0]['title'] = $data['title'] ?? $service->name;
        $proposal = new Proposal([
            'service_id' => $data['service_id'], 'price_cents' => $data['price_cents'], 'deadline_at' => $deadline,
            'conversation_id' => $conversation->id,
            'requirements' => $requirements,
            'ai_min_price_cents' => $minimum,
        ]);
        $proposal->status = 'sent';
        DB::transaction(function () use ($conversation, $proposal, $data) {
            Conversation::whereKey($conversation->id)->lockForUpdate()->firstOrFail();
            $parent = ChatScope::parent($conversation, $data['scope'] ?? null);
            if ($parent) {
                $tasks = fn ($p) => collect($p->requirements)->pluck('task')
                    ->map(fn ($task) => Str::lower(rtrim(Str::squish($task), ".!? ")));
                $extra = $tasks($proposal);
                $related = Proposal::where('parent_proposal_id', $parent->id);
                if ($extra->intersect($tasks($parent))->isNotEmpty()
                    || (clone $related)->where('status', 'sent')->where('deadline_at', '>', now())->exists()
                    || $related->where('status', 'approved')->get(['requirements'])
                        ->contains(fn ($previous) => $extra->intersect($tasks($previous))->isNotEmpty())) {
                    throw ValidationException::withMessages(['scope' => 'Only quote additional work. Check existing tasks and pending proposals first.']);
                }
                $proposal->parent_proposal_id = $parent->id;
            }
            $proposal->through_message_id = DB::table('messages')->whereIn('conversation_id', $conversation->pairIds())->max('id') ?? 0;
            if (!$parent) {
                Conversation::whereKey($conversation->id)->update(['brief_after_id' => null]);
            }
            $proposal->save();
        });

        return redirect()->route('proposals.show', $proposal)->with('status', 'Proposal sent.');
    }

    public function show(Request $request, Proposal $proposal)
    {
        $conversation = $this->authorizedConversation($request, $proposal);
        $invoice = Invoice::where('proposal_id', $proposal->id)->first();
        $project = Project::where('proposal_id', $proposal->id)->first();
        $feeBps = $this->fees()['client_fee_bps'];
        $agreement = config('marketplace.no_use_agreement');

        $parties = $this->parties($conversation, $invoice);

        return view('marketplace.proposal', [...compact('proposal', 'conversation', 'invoice', 'project', 'feeBps', 'agreement'), ...$parties]);
    }

    public function download(Request $request, Proposal $proposal, AgreementPdf $pdf, string $document = 'proposal')
    {
        $conversation = $this->authorizedConversation($request, $proposal);
        $invoice = Invoice::where('proposal_id', $proposal->id)->first();
        abort_if($document === 'invoice' && !$invoice, 404);
        $snapshot = $invoice?->terms_snapshot ?? [];
        $reference = $document === 'invoice' ? $invoice->number : 'PR-'.$proposal->id;
        $heading = $document === 'invoice' ? 'Project invoice' : 'Project proposal';
        $documentType = $document;
        $subtotal = $invoice?->subtotal_cents ?? $proposal->price_cents;
        $total = $invoice?->client_total_cents ?? ($subtotal + (int) round($subtotal * $this->fees()['client_fee_bps'] / 10000));
        $deposit = intdiv($total + 1, 2);
        $currency = $invoice?->currency ?? $proposal->currency ?? 'USD';
        $money = fn (int $amount) => number_format($amount / 100, 2).' '.$currency;
        $requirements = $snapshot['requirements'] ?? $proposal->requirements;
        $agreement = $invoice ? ($snapshot['agreement'] ?? '') : config('marketplace.no_use_agreement');
        $issued = Carbon::parse($document === 'invoice' ? $invoice->issued_at : $proposal->created_at)->utc()->format('M j, Y');
        $deadline = Carbon::parse($snapshot['deadline_at'] ?? $proposal->deadline_at)->utc()->format('M j, Y H:i');
        $agreedAt = isset($snapshot['agreed_at']) ? Carbon::parse($snapshot['agreed_at'])->utc()->format('M j, Y H:i') : null;
        $documentStatus = $invoice ? 'Agreement accepted' : Str::headline($proposal->status);
        $content = $pdf->render([...compact('proposal', 'invoice', 'reference', 'heading', 'documentType', 'subtotal', 'total', 'deposit',
            'money', 'requirements', 'agreement', 'issued', 'deadline', 'agreedAt', 'documentStatus'), ...$this->parties($conversation, $invoice)]);
        $filename = 'RAMZA-'.Str::slug($reference).'.pdf';

        return response($content, 200, ['Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"', 'Cache-Control' => 'private, no-store']);
    }

    private function authorizedConversation(Request $request, Proposal $proposal): Conversation
    {
        $conversation = Conversation::with(['client', 'freelancer'])->findOrFail($proposal->conversation_id);
        abort_unless(in_array($request->user()->id, [$conversation->client_id, $conversation->freelancer_id], true), 403);

        return $conversation;
    }

    private function parties(Conversation $conversation, ?Invoice $invoice): array
    {
        return data_get($invoice?->terms_snapshot, 'parties') ?? [
            'client' => $conversation->client->full_name,
            'freelancer' => $conversation->freelancer->full_name,
            'company' => ClientProfile::whereKey($conversation->client_id)->value('company_name'),
        ];
    }

    public function approve(Request $request, Proposal $proposal, MarketplaceEvents $events)
    {
        $data = $request->validate(['agreement' => 'accepted', 'agreement_text' => 'required|string|max:1000']);
        $agreement = config('marketplace.no_use_agreement');
        if (trim($data['agreement_text']) !== 'I agree') {
            throw ValidationException::withMessages(['agreement_text' => 'Type I agree to accept the written terms.']);
        }
        $project = DB::transaction(function () use ($request, $proposal, $events, $agreement) {
            $proposal = Proposal::lockForUpdate()->findOrFail($proposal->id);
            $conversation = Conversation::findOrFail($proposal->conversation_id);
            abort_unless($conversation->client_id === $request->user()->id, 403);
            if ($proposal->status === 'approved') {
                return Project::where('proposal_id', $proposal->id)->firstOrFail();
            }
            if ($proposal->parent_proposal_id) {
                ChatScope::parent($conversation, $proposal->parent_proposal_id);
            }
            if ($proposal->status !== 'sent' || !$proposal->deadline_at->isFuture()) {
                throw ValidationException::withMessages(['proposal' => 'This proposal is no longer available.']);
            }
            if (!$proposal->parent_proposal_id) {
                Conversation::whereKey($conversation->id)->where('brief_after_id', '<', $proposal->through_message_id ?? 0)
                    ->update(['brief_after_id' => null]);
            }
            $proposal->forceFill(['status' => 'approved', 'approved_at' => now(), 'no_use_agreement_at' => now()])->save();
            $fees = $this->fees();
            Invoice::create(['proposal_id' => $proposal->id, 'number' => 'INV-'.Str::upper(Str::random(12)),
                'subtotal_cents' => $proposal->price_cents, ...$fees,
                'client_total_cents' => $proposal->price_cents + (int) round($proposal->price_cents * $fees['client_fee_bps'] / 10000),
                'terms_snapshot' => ['requirements' => $proposal->requirements, 'deadline_at' => $proposal->deadline_at->toISOString(),
                    'agreement' => $agreement, 'client_confirmation' => 'I agree', 'agreed_at' => $proposal->no_use_agreement_at->toISOString(),
                    'parties' => $this->parties($conversation, null)]]);
            $project = Project::create(['proposal_id' => $proposal->id, 'client_id' => $conversation->client_id,
                'freelancer_id' => $conversation->freelancer_id, 'deadline_at' => $proposal->deadline_at]);
            $events->record($conversation->client_id, 'proposal.approved', 'proposal', $proposal->id);
            $events->notify($conversation->freelancer_id, 'proposal.approved', ['project_id' => $project->id]);

            return $project;
        });

        return redirect()->route('projects.show', $project)->with('status', 'Proposal approved and invoice ready.');
    }

    private function fees(): array
    {
        return app(\App\Services\MarketplaceSettings::class)->fees();
    }
}
