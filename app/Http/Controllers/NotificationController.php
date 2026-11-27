<?php

namespace App\Http\Controllers;

use App\Models\MarketplaceNotification;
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

        if ($request->user()->role === 'admin') {
            return view('marketplace.admin', ['section' => 'notifications', 'days' => 30, ...$data]);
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
        $threads = $viewer->role === 'admin' ? collect() : MarketplaceNotification::unreadChats($viewer->id);

        return response()->json([
            'unread' => $inbox->whereNull('read_at')->count(),
            'unread_conversations' => $threads->count(),
            'threads' => (object) $threads->all(),
            'notification_list' => view('marketplace.partials.notification-list', compact('notifications'))->render(),
        ])->header('Cache-Control', 'private, no-store');
    }
}
