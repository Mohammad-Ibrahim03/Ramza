<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use App\Models\MarketplaceNotification;
use App\Models\Message;
use App\Models\Proposal;
use App\Models\Project;
use App\Models\Payment;
use App\Models\Service;
use App\Models\Subscription;
use App\Models\User;
use App\Services\MarketplaceEvents;
use App\Services\Ai\ConversationBrief;
use App\Services\UploadScanner;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\Request;

class ConversationController extends Controller
{
    public function index(Request $request)
    {
        $conversations = $this->inbox($request)->simplePaginate(20);

        $unreadByThread = \App\Models\MarketplaceNotification::unreadChats($request->user()->id);
        return $request->header('X-Ramza-Chat') === 'threads'
            ? $this->threadResults($conversations, $unreadByThread)
            : view('marketplace.conversations', compact('conversations', 'unreadByThread'));
    }

    public function store(Request $request, User $freelancer)
    {
        abort_unless($freelancer->role === 'freelancer' && $freelancer->is_active && $freelancer->freelancerProfile, 404);
        $conversation = Conversation::firstOrCreate(['client_id' => $request->user()->id, 'freelancer_id' => $freelancer->id, 'brief_id' => null]);

        return redirect()->route('conversations.show', $conversation);
    }

    public function show(Request $request, Conversation $conversation)
    {
        $this->authorizeParticipant($request, $conversation);
        if ($request->header('X-Ramza-Chat') === 'threads') {
            return $this->threadResults($this->inbox($request)->simplePaginate(20, pageName: 'threads'),
                MarketplaceNotification::unreadChats($request->user()->id), $conversation);
        }

        $messages = Message::where('conversation_id', $conversation->id)->latest('id')->simplePaginate(30);
        if ($messages->onFirstPage() && ($latest = $messages->getCollection()->first())) {
            $this->markChatRead($conversation, $request->user()->id, $latest);
        }
        $conversations = $this->inbox($request)->simplePaginate(20, pageName: 'threads');
        $viewer = $request->user();
        $visibleThread = $conversations->getCollection()->firstWhere('id', $conversation->id);
        $counterpart = $visibleThread?->counterpart($viewer->id)
            ?? User::findOrFail($viewer->id === $conversation->client_id ? $conversation->freelancer_id : $conversation->client_id);
        $proposals = Proposal::with(['invoice:id,proposal_id,number', 'project:id,proposal_id'])
            ->where('conversation_id', $conversation->id)->latest()->orderBy('id')
            ->paginate(8, ['id', 'requirements', 'price_cents', 'status'], 'proposals')->withQueryString();
        $services = $viewer->id === $conversation->freelancer_id
            ? Service::where('is_active', true)->orderBy('name')->get(['id', 'name', 'min_price_cents'])
            : collect();

        $canUseBriefAssistant = $viewer->id === $conversation->freelancer_id && Subscription::allowsBriefAssistant($viewer->id);
        $tipProjects = Project::where('client_id', $conversation->client_id)->where('freelancer_id', $conversation->freelancer_id)
            ->whereHas('proposal', fn ($query) => $query->where('conversation_id', $conversation->id))
            ->whereNotNull('final_paid_at')
            ->where(fn ($query) => $query->where('status', 'completed')->orWhereNotNull('client_completed_at'))
            ->with('proposal.invoice:id,proposal_id,currency')->newestApproved()->limit(15)->get();
        $tipsByProject = Payment::whereIn('project_id', $tipProjects->modelKeys())->where('kind', 'tip')
            ->where('status', 'settled')->get()->keyBy('project_id');
        $tipProjects = $tipProjects->filter(fn (Project $project) => $tipsByProject->has($project->id)
            || ($viewer->id === $conversation->client_id && $project->canReceiveTip() && $project->proposal->invoice));

        $unreadByThread = \App\Models\MarketplaceNotification::unreadChats($viewer->id);
        return view('marketplace.chat', compact('conversation', 'conversations', 'counterpart', 'messages', 'proposals', 'services', 'canUseBriefAssistant', 'unreadByThread', 'tipProjects', 'tipsByProject'));
    }

    public function message(Request $request, Conversation $conversation, MarketplaceEvents $events, UploadScanner $scanner)
    {
        $this->authorizeParticipant($request, $conversation);
        $data = $request->validate([
            'body' => 'nullable|required_without:image|string|max:5000',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048|dimensions:max_width=4096,max_height=4096',
        ]);
        $path = null;
        if ($image = $request->file('image')) {
            $scanner->check($image);
            $path = $image->store('chat-images/'.$conversation->id, 'local');
            if (!$path) {
                throw ValidationException::withMessages(['image' => 'The image could not be saved.']);
            }
        }
        try {
            $message = DB::transaction(function () use ($request, $conversation, $data, $events, $path) {
                Conversation::whereKey($conversation->id)->lockForUpdate()->firstOrFail();
                $sender = $request->user();
                $message = Message::create(['conversation_id' => $conversation->id, 'sender_id' => $sender->id,
                    'body' => $data['body'] ?? '', 'attachments' => $path ? [['kind' => 'image', 'path' => $path]] : []]);
                $conversation->update(['last_message_at' => now()]);
                $recipient = $sender->id === $conversation->client_id ? $conversation->freelancer_id : $conversation->client_id;
                $events->notify($recipient, 'message.received', ['title' => $sender->full_name,
                    'conversation_id' => $conversation->id, 'message_id' => $message->id, 'chat_state' => 'unread']);

                return $message;
            });
        } catch (\Throwable $error) {
            if ($path) Storage::disk('local')->delete($path);
            throw $error;
        }

        if ($request->expectsJson()) {
            return response()->json($this->messageData($conversation, $message, $request->user()->id), 201);
        }

        return back();
    }

    public function updates(Request $request, Conversation $conversation)
    {
        $this->authorizeParticipant($request, $conversation);
        if ($request->has('before')) {
            $before = $request->validate(['before' => 'required|integer|min:1'])['before'];
            $older = Message::where('conversation_id', $conversation->id)->where('id', '<', $before)
                ->latest('id')->limit(31)->get();

            return response()->json([
                'messages' => $older->take(30)->reverse()->values()
                    ->map(fn (Message $message) => $this->messageData($conversation, $message, $request->user()->id)),
                'has_more' => $older->count() > 30,
            ], headers: ['Cache-Control' => 'private, no-store']);
        }

        $after = $request->validate(['after' => 'required|integer|min:0'])['after'];
        $viewer = $request->user()->id;
        $messages = Message::where('conversation_id', $conversation->id)->where('id', '>', $after)
            ->orderBy('id')->limit(50)->get();
        $lastReceived = $messages->last(fn (Message $message) => $message->sender_id !== $viewer);
        if ($lastReceived) {
            $this->markChatRead($conversation, $viewer, $lastReceived);
        }

        return response()->json([
            'messages' => $messages->map(fn (Message $message) => $this->messageData($conversation, $message, $viewer)),
        ], headers: ['Cache-Control' => 'private, no-store']);
    }

    private function markChatRead(Conversation $conversation, string $viewer, Message $through): void
    {
        MarketplaceNotification::where('user_id', $viewer)->where('type', 'message.received')
            ->where('payload->conversation_id', $conversation->id)->unreadChat()
            ->where(fn ($delivered) => $delivered
                ->where('payload->message_id', '<=', $through->id)
                ->orWhere(fn ($legacy) => $legacy->whereNull('payload->message_id')->where('created_at', '<=', $through->created_at)))
            ->update(['read_at' => now(), 'payload' => DB::raw("JSON_SET(payload, '$.chat_state', 'read')")]);
    }

    private function messageData(Conversation $conversation, Message $message, string $viewer): array
    {
        return [
            'id' => (string) $message->id,
            'sent' => $message->sender_id === $viewer,
            'body' => $message->body,
            'image_url' => data_get($message->attachments, '0.kind') === 'image' ? route('conversations.image', [$conversation, $message]) : null,
            'timestamp' => $message->created_at->toIso8601String(),
            'time' => $message->created_at->format('H:i T'),
            'date' => $message->created_at->toDateString(),
            'day' => $message->created_at->format('l, M j, Y'),
        ];
    }

    public function image(Request $request, Conversation $conversation, Message $message)
    {
        $this->authorizeParticipant($request, $conversation);
        abort_unless($message->conversation_id === $conversation->id && data_get($message->attachments, '0.kind') === 'image', 404);
        $path = data_get($message->attachments, '0.path');
        abort_unless(is_string($path) && str_starts_with($path, 'chat-images/'.$conversation->id.'/') && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, headers: ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }

    private function authorizeParticipant(Request $request, Conversation $conversation): void
    {
        abort_unless(in_array($request->user()->id, [$conversation->client_id, $conversation->freelancer_id], true), 403);
    }

    public function brief(Request $request, Conversation $conversation, ConversationBrief $brief, \App\Services\Ai\ProposalDraft $draft, \App\Services\Ai\GeminiMarketplace $gemini)
    {
        $this->authorizeParticipant($request, $conversation);
        abort_unless($request->user()->id === $conversation->freelancer_id, 403);
        $plan = Subscription::paidPlan($request->user()->id, 'freelancer');
        abort_unless($plan, 403, 'Brief assistant requires an active paid plan.');
        $messages = Message::where('conversation_id', $conversation->id)->where('sender_id', $conversation->client_id)->where('body', '!=', '')
            ->latest('id')->limit(60)->pluck('body');

        $limit = (int) ($plan->features['brief_daily'] ?? 10);
        $key = 'brief-daily:'.$request->user()->id.':'.today()->toDateString();
        $summary = [];
        if ($messages->isNotEmpty()) {
            $reserved = \Illuminate\Support\Facades\RateLimiter::increment($key, 86400);
            try {
                if ($reserved <= $limit) {
                    $summary = $gemini->clarify($messages);
                }
            } finally {
                if (!$summary) {
                    \Illuminate\Support\Facades\RateLimiter::decrement($key, 86400);
                }
            }
        }
        $summary = $summary ?: $brief->explain($messages);
        $summary['aiRemaining'] = max(0, $limit - \Illuminate\Support\Facades\RateLimiter::attempts($key));
        $summary['draft'] = $draft->build($conversation, $messages, $summary);

        return response()->json($summary, headers: ['Cache-Control' => 'private, no-store']);
    }

    private function threadResults(
        \Illuminate\Pagination\Paginator $conversations,
        \Illuminate\Support\Collection $unreadByThread,
        ?Conversation $conversation = null
    ): \Illuminate\Http\Response {
        return response()->view('marketplace.chat.thread-results', compact('conversations', 'unreadByThread', 'conversation'))
            ->header('X-Ramza-Chat', 'threads')->header('Cache-Control', 'private, no-store');
    }

    private function inbox(Request $request)
    {
        $column = $request->user()->role === 'client' ? 'client_id' : 'freelancer_id';
        $relation = $column === 'client_id' ? 'freelancer' : 'client';
        $search = trim((string) ($request->validate(['thread_search' => 'nullable|string|max:100'])['thread_search'] ?? ''));

        return Conversation::with(['client', 'freelancer', 'latestMessage'])
            ->where($column, $request->user()->id)
            ->when($search !== '', fn ($query) => $query->whereHas($relation, fn ($person) => $person->where('full_name', 'like', '%'.$search.'%')))
            ->latest('last_message_at')->orderByDesc('id');
    }
}
