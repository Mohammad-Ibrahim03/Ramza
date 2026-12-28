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
use App\Services\ChatScope;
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
        $conversations = $this->inbox($request);

        $unreadByThread = \App\Models\MarketplaceNotification::unreadChats($request->user()->id);
        return $request->header('X-Ramza-Chat') === 'threads'
            ? $this->threadResults($conversations, $unreadByThread)
            : view('marketplace.conversations', compact('conversations', 'unreadByThread'));
    }

    public function store(Request $request, User $freelancer)
    {
        abort_unless($freelancer->role === 'freelancer' && $freelancer->is_active && $freelancer->freelancerProfile, 404);
        $conversation = Conversation::forPair($request->user()->id, $freelancer->id);

        return redirect()->route('conversations.show', $conversation);
    }

    public function show(Request $request, Conversation $conversation, \App\Services\MessageWindow $window)
    {
        $this->authorizeParticipant($request, $conversation);
        if ($request->header('X-Ramza-Chat') === 'threads') {
            return $this->threadResults($this->inbox($request, 'threads'),
                MarketplaceNotification::unreadChats($request->user()->id), $conversation);
        }

        $conversation = Conversation::forPair($conversation->client_id, $conversation->freelancer_id);
        $result = $window->read($request, $conversation);
        $messages = $result['messages'];
        $conversations = $this->inbox($request, 'threads');
        $viewer = $request->user();
        $visibleThread = $conversations->getCollection()->firstWhere('id', $conversation->id);
        $counterpart = $visibleThread?->counterpart($viewer->id)
            ?? User::findOrFail($viewer->id === $conversation->client_id ? $conversation->freelancer_id : $conversation->client_id);
        $proposals = Proposal::with(['invoice:id,proposal_id,number,currency', 'project:id,proposal_id'])
            ->whereIn('conversation_id', $conversation->pairIds())->latest()->orderBy('id')
            ->paginate(8, ['id', 'parent_proposal_id', 'requirements', 'price_cents', 'status', 'deadline_at'], 'proposals')->withQueryString();
        $services = $viewer->id === $conversation->freelancer_id
            ? Service::where('is_active', true)->orderBy('name')->get(['id', 'name', 'min_price_cents'])
            : collect();

        $canUseBriefAssistant = $viewer->id === $conversation->freelancer_id && Subscription::allowsBriefAssistant($viewer->id);
        $tipProjects = Project::where('client_id', $conversation->client_id)->where('freelancer_id', $conversation->freelancer_id)
            ->whereNotNull('final_paid_at')
            ->where(fn ($query) => $query->where('status', 'completed')->orWhereNotNull('client_completed_at'))
            ->with('proposal.invoice:id,proposal_id,currency')->newestApproved()->limit(15)->get();
        $tipsByProject = Payment::whereIn('project_id', $tipProjects->modelKeys())->where('kind', 'tip')
            ->where('status', 'settled')->get()->keyBy('project_id');
        $tipProjects = $tipProjects->filter(fn (Project $project) => $tipsByProject->has($project->id)
            || ($viewer->id === $conversation->client_id && $project->canReceiveTip() && $project->proposal->invoice));

        if (!$result['historical'] && $messages->onFirstPage() && ($latest = $messages->getCollection()->first())) {
            $this->markChatRead($conversation, $viewer->id, $latest);
        }
        $unreadByThread = \App\Models\MarketplaceNotification::unreadChats($viewer->id);
        $topics = ChatScope::active($conversation)->latest()->get(['id', 'requirements']);
        $needsBoundary = ChatScope::needsBoundary($conversation);
        $startAfter = $viewer->id === $conversation->freelancer_id
            ? ChatScope::boundary($conversation) : null;
        $followUps = $startAfter !== null && $conversation->brief_after_id !== null && $canUseBriefAssistant
            ? ChatScope::followUps($conversation) : collect();
        return view('marketplace.chat', $result + compact('followUps', 'startAfter', 'needsBoundary', 'topics', 'conversation', 'conversations', 'counterpart', 'proposals', 'services', 'canUseBriefAssistant', 'unreadByThread', 'tipProjects', 'tipsByProject'));
    }

    public function message(Request $request, Conversation $conversation, MarketplaceEvents $events, UploadScanner $scanner)
    {
        $this->authorizeParticipant($request, $conversation);
        $conversation = Conversation::forPair($conversation->client_id, $conversation->freelancer_id);
        $data = $request->validate([
            'body' => 'nullable|required_without:image|string|max:5000',
            'scope' => 'prohibited',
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
                $scope = ChatScope::active($conversation)->exists() ? 'general' : 'new';
                $sender = $request->user();
                $message = Message::create(['conversation_id' => $conversation->id, 'sender_id' => $sender->id,
                    'brief_scope' => $scope,
                    'body' => $data['body'] ?? '', 'attachments' => $path ? [['kind' => 'image', 'path' => $path]] : []]);
                $conversation->update(['last_message_at' => now()]);
                $recipient = $sender->id === $conversation->client_id ? $conversation->freelancer_id : $conversation->client_id;
                $events->notify($recipient, 'message.received', ['title' => $sender->profileName(),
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
            $older = \App\Services\MessageWindow::relative($conversation, (int) $before, '<')->limit(31)->get();

            return response()->json([
                'messages' => $older->take(30)->reverse()->values()
                    ->map(fn (Message $message) => $this->messageData($conversation, $message, $request->user()->id)),
                'has_more' => $older->count() > 30,
            ], headers: ['Cache-Control' => 'private, no-store']);
        }

        $after = $request->validate(['after' => 'required|integer|min:0'])['after'];
        $viewer = $request->user()->id;
        $messages = \App\Services\MessageWindow::relative($conversation, (int) $after, '>')->limit(50)->get();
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
            ->whereIn('payload->conversation_id', $conversation->pairIds())->unreadChat()
            ->where(fn ($delivered) => $delivered
                ->whereIn('payload->message_id', Message::select('id')
                    ->whereIn('conversation_id', $conversation->pairIds())
                    ->whereRowValues(['created_at', 'id'], '<=', [$through->created_at, $through->id]))
                ->orWhere(fn ($legacy) => $legacy->whereNull('payload->message_id')->where('created_at', '<=', $through->created_at)))
            ->update(['read_at' => now(), 'payload' => DB::raw("JSON_SET(payload, '$.chat_state', 'read')")]);
    }

    private function messageData(Conversation $conversation, Message $message, string $viewer): array
    {
        return [
            'id' => (string) $message->id,
            'sent' => $message->sender_id === $viewer,
            'scope' => $message->brief_scope,
            'body' => $message->body,
            'image_url' => data_get($message->attachments, '0.kind') === 'image' ? route('conversations.image', [$message->conversation_id, $message]) : null,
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

    public function startRequest(Request $request, Conversation $conversation)
    {
        abort_unless($request->user()->id === $conversation->freelancer_id, 403);
        DB::transaction(function () use ($conversation, $request) {
            $thread = Conversation::whereKey($conversation->id)->lockForUpdate()->firstOrFail();
            $id = $request->validate(['message_id' => 'required|integer|min:1'])['message_id'];
            $message = Message::whereIn('conversation_id', $thread->pairIds())
                ->where('sender_id', $thread->client_id)
                ->where('id', '>', ChatScope::boundary($thread))
                ->where(fn ($q) => $q->whereIn('brief_scope', ['new', 'general'])->orWhereNull('brief_scope'))
                ->findOrFail($id);
            $thread->brief_after_id = $message->id - 1;
            $thread->save();
        });

        return redirect()->route('conversations.show', $conversation)
            ->with('status', 'The next brief starts with the selected message.');
    }

    public function brief(Request $request, Conversation $conversation, ConversationBrief $brief, \App\Services\Ai\ProposalDraft $draft, \App\Services\Ai\GeminiMarketplace $gemini)
    {
        $this->authorizeParticipant($request, $conversation);
        abort_unless($request->user()->id === $conversation->freelancer_id, 403);
        $plan = Subscription::paidPlan($request->user()->id, 'freelancer');
        abort_unless($plan?->briefLimit() > 0, 403, 'Brief assistant is not included in your plan.');
        $input = $request->validate([
            'scope' => 'nullable|in:new', 'include' => 'sometimes|array|max:59',
            'include.*' => 'integer|min:1|distinct',
        ]);
        [$messages, $first] = ChatScope::context($conversation, $input['include'] ?? []);

        $limit = $plan->briefLimit();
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
        $summary['draft'] = $draft->build($conversation, $messages, $summary, $first);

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

    private function inbox(Request $request, string $pageName = 'page')
    {
        $column = $request->user()->role === 'client' ? 'client_id' : 'freelancer_id';
        $relation = $column === 'client_id' ? 'freelancer' : 'client';
        $search = trim((string) ($request->validate(['thread_search' => 'nullable|string|max:100'])['thread_search'] ?? ''));

        // Paginate people first so a contact never spans two pages.
        $peer = $relation.'_id';
        $people = Conversation::select($peer)->selectRaw('MAX(last_message_at) AS recent')
            ->where($column, $request->user()->id)
            ->when($search !== '', fn ($query) => $query->whereHas($relation, fn ($person) => $person->where(function ($names) use ($search, $relation) {
                $names->where('full_name', 'like', '%'.$search.'%');
                if ($relation === 'client') {
                    $names->orWhereHas('clientProfile', fn ($profile) => $profile->where('company_name', 'like', '%'.$search.'%'));
                }
            })))
            ->groupBy($peer)->orderByDesc('recent')->orderByDesc($peer)
            ->simplePaginate(20, pageName: $pageName);

        $threads = Conversation::with(['client.clientProfile:user_id,company_name', 'freelancer', 'latestMessage'])
            ->where($column, $request->user()->id)
            ->whereIn($peer, $people->pluck($peer))
            ->latest('last_message_at')->orderByDesc('id')->get();

        return $people->setCollection($threads);
    }
}
