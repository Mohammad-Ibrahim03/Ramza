<?php

namespace App\Http\Controllers;

use App\Models\MarketplaceNotification;
use App\Models\Conversation;
use Illuminate\Support\Str;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    private const CATEGORIES = [
        'messages' => ['Messages', ['message.']],
        'projects' => ['Projects', ['project.', 'proposal.', 'payment.', 'delivery.']],
        'support' => ['Support', ['support.', 'review.', 'privacy.', 'ticket.']],
        'applications' => ['Applications', ['application.']],
    ];

    public function index(Request $request)
    {
        $inbox = MarketplaceNotification::where('user_id', $request->user()->id);
        $unread = (clone $inbox)->whereNull('read_at')->count();
        $filters = $request->validate(['read_status' => 'nullable|in:read,unread',
            'category' => 'nullable|in:'.implode(',', array_keys(self::CATEGORIES))]);
        $filter = $filters['read_status'] ?? null;
        $category = $filters['category'] ?? null;
        $categories = array_map(fn ($category) => $category[0], self::CATEGORIES);
        $notifications = $inbox->when($filter, fn ($query) => $filter === 'unread' ? $query->whereNull('read_at') : $query->whereNotNull('read_at'))
            ->when($category, function ($query) use ($category) {
                $query->where(function ($types) use ($category) {
                    foreach (self::CATEGORIES[$category][1] as $prefix) {
                        $types->orWhere('type', 'like', $prefix.'%');
                    }
                });
            })->latest('created_at')->orderByDesc('id')->paginate(12)->withQueryString();
        $data = compact('notifications', 'unread', 'categories', 'category', 'filter');

        if (in_array($request->user()->role, ['admin', 'support'], true)) {
            return view('marketplace.admin', ['section' => 'notifications', 'days' => 30,
                'notificationTotal' => $filter || $category
                    ? MarketplaceNotification::where('user_id', $request->user()->id)->count()
                    : $notifications->total(), ...$data]);
        }

        return view('marketplace.notifications', $data);
    }

    public function read(Request $request): RedirectResponse
    {
        MarketplaceNotification::where('user_id', $request->user()->id)
            ->whereNull('read_at')->update(['read_at' => now()]);

        return back();
    }

    public function summary(Request $request)
    {
        $viewer = $request->user();
        $inbox = MarketplaceNotification::where('user_id', $viewer->id);
        $notifications = (clone $inbox)->latest('id')->limit(5)->get();
        $threads = in_array($viewer->role, ['admin','support'], true) ? collect() : MarketplaceNotification::unreadChats($viewer->id);
        $validated = $request->validate(['preview' => 'sometimes|array|max:21', 'preview.*' => 'uuid',
            'notification_revision' => 'sometimes|string|size:64']);
        $revision = hash('sha256', serialize($notifications->map->getRawOriginal()->all()));
        $unchanged = ($validated['notification_revision'] ?? null) === $revision;
        $previews = collect();
        if (!empty($validated['preview']) && in_array($viewer->role, ['client', 'freelancer'], true)) {
            $column = $viewer->role === 'client' ? 'client_id' : 'freelancer_id';
            $previews = Conversation::where($column, $viewer->id)->whereKey($validated['preview'])
                ->with('latestMessage')->get()->mapWithKeys(function (Conversation $thread) use ($viewer) {
                    $message = $thread->latestMessage;

                    return $message ? [$thread->id => [
                        'id' => (string) $message->id,
                        'text' => Str::limit(Str::squish($message->body ?: 'Image attachment'), 65),
                        'timestamp' => $message->created_at->toIso8601String(),
                        'sent' => $message->sender_id === $viewer->id,
                    ]] : [];
                });
        }

        return response()->json([
            'unread' => $inbox->whereNull('read_at')->count(),
            'unread_conversations' => $threads->count() > 1 ? MarketplaceNotification::unreadConversationCount($viewer->id) : $threads->count(),
            'threads' => (object) $threads->all(),
            'previews' => (object) $previews->all(),
            'notification_revision' => $revision,
            'recent_notifications' => $unchanged ? [] : $notifications->map(fn (MarketplaceNotification $notification) => [
                'id' => (string) $notification->id,
                'type' => $notification->type,
                'destination' => $notification->destination(),
                'title' => Str::headline(str_replace('.', ' ', $notification->type)),
                'message' => is_string($title = data_get($notification->payload, 'title')) ? Str::limit($title, 140) : null,
                'unread' => $notification->read_at === null,
            ])->values(),
            'notification_list' => $unchanged ? null : view('marketplace.partials.notification-list', compact('notifications'))->render(),
        ])->header('Cache-Control', 'private, no-store');
    }
}
