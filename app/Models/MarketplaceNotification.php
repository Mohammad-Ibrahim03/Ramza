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
            ->join('conversations as chats', fn ($join) => $join->whereRaw("chats.id = JSON_UNQUOTE(JSON_EXTRACT(notifications.payload, '$.conversation_id'))"))
            ->selectRaw('COUNT(DISTINCT chats.client_id, chats.freelancer_id) AS total')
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
        $role = auth()->user()?->role;
        $staff = in_array($role, ['admin', 'support'], true);
        $payload = $this->payload ?? [];
        $type = $this->type;
        $uuid = static fn ($value) => is_string($value) && \Illuminate\Support\Str::isUuid($value);
        $legacy = $payload['id'] ?? null;
        $ticket = $payload['ticket_id'] ?? (str_starts_with($type, 'ticket.') ? $legacy : null);
        $project = $payload['project_id'] ?? (str_starts_with($type, 'delivery.') ? $legacy : null);
        $conversation = $payload['conversation_id'] ?? null;

        if ($staff) {
            $application = $payload['application_id'] ?? (str_starts_with($type, 'application.') ? $legacy : null);
            if ($uuid($application)) return route('admin.applications.review', $application);
            if ($uuid($ticket)) {
                $side = $payload['side'] ?? null;
                return route('admin.support.show', in_array($side, ['client', 'freelancer'], true)
                    ? [$ticket, 'side' => $side] : [$ticket]);
            }
            if ($uuid($project)) return route('admin.projects.show', $project);
            if ($type === 'review.reported') {
                return route($role === 'support' ? 'admin.operations' : 'admin.section', 'reported-reviews');
            }
            if ($type === 'privacy.deletion_requested' && $role === 'admin') {
                return route('admin.section', 'moderation');
            }
        } else {
            if ($type === 'privacy.deletion_request_updated') return route('account-data.show');
            if ($uuid($ticket)) return route('tickets.show', $ticket);
            if ($uuid($project) && $type !== 'message.received') return route('projects.show', $project);
            if ($uuid($conversation)) {
                $message = $payload['message_id'] ?? null;
                $params = ['conversation' => $conversation];
                if (is_scalar($message) && preg_match('/^[1-9][0-9]{0,17}$/D', (string) $message)) {
                    $params['message'] = $message;
                }

                return route('conversations.show', $params);
            }
            if ($type === 'review.report_updated') {
                return route('talent.show', $this->user_id).'#profile-reviews-heading';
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
