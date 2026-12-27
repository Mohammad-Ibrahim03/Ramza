<?php

namespace App\Services;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\Proposal;
use Illuminate\Validation\ValidationException;

final class ChatScope
{
    public static function active(Conversation $thread)
    {
        return Proposal::whereIn('conversation_id', $thread->pairIds())->where('status', 'approved')
            ->whereHas('project', fn ($q) => $q->where('client_id', $thread->client_id)
                ->where('freelancer_id', $thread->freelancer_id)
                ->whereNotIn('status', ['completed', 'cancelled', 'disputed'])->whereNull('client_completed_at'));
    }

    public static function parent(Conversation $thread, ?string $scope): ?Proposal
    {
        if (!$scope || $scope === 'new') {
            return null;
        }
        $parent = self::active($thread)->find($scope);
        if (!$parent) {
            throw ValidationException::withMessages(['scope' => 'Choose an active project in this conversation. Reload to update the list.']);
        }
        return $parent;
    }

    public static function needsBoundary(Conversation $thread): bool
    {
        return $thread->brief_after_id === null && Proposal::whereIn('conversation_id', $thread->pairIds())
            ->where('status', 'approved')->exists();
    }

    public static function boundary(Conversation $thread): int
    {
        return (int) Proposal::whereIn('conversation_id', $thread->pairIds())->whereNull('parent_proposal_id')->max('through_message_id');
    }

    public static function followUps(Conversation $thread)
    {
        return Message::whereIn('conversation_id', $thread->pairIds())
            ->where('sender_id', $thread->client_id)
            ->where(fn ($q) => $q->where('brief_scope', 'general')->orWhereNull('brief_scope'))
            ->where('id', '>', $thread->brief_after_id + 1)->where('body', '!=', '')
            ->oldest('id')->limit(59)->get(['id', 'body']);
    }

    public static function context(Conversation $thread, array $include = []): array
    {
        abort_if(self::needsBoundary($thread), 403);
        $history = Proposal::whereIn('conversation_id', $thread->pairIds());
        $first = $thread->brief_after_id === null && !$history->exists();
        $boundary = max((int) $thread->brief_after_id, self::boundary($thread));
        $messages = Message::whereIn('conversation_id', $thread->pairIds())
            ->where('sender_id', $thread->client_id)->where('body', '!=', '')
            ->where(function ($query) use ($first, $thread, $include) {
                $query->where('brief_scope', 'new');
                if ($thread->brief_after_id !== null) {
                    // During parallel work, only explicitly selected general messages belong to the new brief.
                    $query->orWhere(fn ($q) => $q
                        ->where(fn ($scope) => $scope->where('brief_scope', 'general')->orWhereNull('brief_scope'))
                        ->whereIn('id', [$thread->brief_after_id + 1, ...$include]));
                }
                if ($first) {
                    $query->orWhereNull('brief_scope');
                }
            })->where('id', '>', $boundary)->latest('id')->limit(60)->pluck('body');
        return [$messages, $first];
    }
}
