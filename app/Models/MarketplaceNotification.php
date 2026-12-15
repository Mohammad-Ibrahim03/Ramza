<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MarketplaceNotification extends Model
{
    public function scopeUnreadChat($query)
    {
        return $query->where('type', 'message.received')->where(function ($state) {
            $state->where('payload->chat_state', 'unread')
                ->orWhere(fn ($legacy) => $legacy->whereNull('payload->chat_state')->whereNull('read_at'));
        });
    }

    private static function unreadThreads(string $userId): \Illuminate\Database\Eloquent\Builder
    {
        return self::where('user_id', $userId)->unreadChat()->whereExists(function ($query) use ($userId) {
            $query->selectRaw('1')->from('conversations')
                ->whereRaw("conversations.id = JSON_UNQUOTE(JSON_EXTRACT(notifications.payload, '$.conversation_id'))")
                ->where(fn ($participants) => $participants->where('client_id', $userId)->orWhere('freelancer_id', $userId));
        });
    }

    public static function unreadConversationCount(string $userId): int
    {
        return (int) self::unreadThreads($userId)->toBase()
            ->selectRaw("COUNT(DISTINCT JSON_UNQUOTE(JSON_EXTRACT(payload, '$.conversation_id'))) AS total")
            ->value('total');
    }

    public static function unreadChats(string $userId): \Illuminate\Support\Collection
    {
        return self::unreadThreads($userId)
            ->selectRaw("JSON_UNQUOTE(JSON_EXTRACT(payload, '$.conversation_id')) as conversation, COUNT(*) as total")
            ->groupBy('conversation')->pluck('total', 'conversation');
    }

    public function destination(): string
    {
        if (auth()->user()?->role === 'support') {
            if ($this->type === 'application.overdue') return route('admin.applications.review', $this->payload['id']);
            if (in_array($this->type, ['ticket.overdue','ticket.due_soon'], true)) return route('admin.support.show', $this->payload['id']);
            if ($this->type === 'application.pending') return route('admin.applications.review', $this->payload['application_id']);
            if ($this->type === 'review.reported') return route('admin.operations', 'reported-reviews');
            if ($this->type === 'support.reply') return route('admin.support.show', $this->payload['ticket_id']);
        }
        if ($this->type === 'ticket.opened' && in_array(auth()->user()?->role, ['admin', 'support'], true)) {
            return route('admin.support.show', $this->payload['ticket_id']);
        }

        if ($this->type === 'privacy.deletion_request_updated') {
            return route('account-data.show');
        }

        foreach (['ticket_id' => 'tickets.show', 'conversation_id' => 'conversations.show', 'project_id' => 'projects.show'] as $key => $route) {
            $id = data_get($this->payload, $key);
            if (is_string($id) && \Illuminate\Support\Str::isUuid($id) && auth()->user()?->role !== 'admin') {
                return route($route, $id);
            }
        }

        return route('notifications.index').'#notification-'.$this->id;
    }

    protected $table = 'notifications';
    protected $guarded = ['id', 'status', 'created_at'];
    const UPDATED_AT = null;

    protected function casts(): array
    {
        return ['payload' => 'array'];
    }
}
