<?php

namespace App\Services;

use App\Models\Conversation;
use App\Models\Message;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;

final class MessageWindow
{
    private const SIZE = 30;

    public static function relative(Conversation $conversation, int $id, string $operator)
    {
        $query = Message::whereIn('conversation_id', $conversation->pairIds());
        if ($id) {
            $pivot = (clone $query)->findOrFail($id, ['id', 'created_at']);
            $query->whereRowValues(['created_at', 'id'], $operator, [$pivot->created_at, $id]);
        }
        $direction = $operator === '<' ? 'desc' : 'asc';

        return $query->orderBy('created_at', $direction)->orderBy('id', $direction);
    }

    /** @return array{messages: Paginator, historical: bool, older: ?int, newer: ?int} */
    public function read(Request $request, Conversation $conversation): array
    {
        $history = Message::whereIn('conversation_id', $conversation->pairIds());
        $older = $newer = null;
        $historical = false;
        if ($request->query->has('message')) {
            $raw = $request->query('message');
            $target = $request->integer('message');
            abort_unless(is_string($raw) && (string) $target === $raw && $target > 0, 404);
            // Legacy project threads can have overlapping, out-of-order IDs.
            $batch = self::relative($conversation, $target, '>=')->limit(self::SIZE + 1)->get();
            abort_unless($batch->first()?->id === $target, 404);
            if (! $request->query->has('page') && $batch->count() > self::SIZE) {
                $historical = true;
                $newer = $batch->pop()->id;
                $older = self::relative($conversation, $target, '<')->limit(self::SIZE)->pluck('id')->last();
                $messages = new Paginator($batch->reverse()->values(), self::SIZE, 1);

                return compact('messages', 'historical', 'older', 'newer');
            }
        }

        $messages = $history->latest()->latest('id')->simplePaginate(self::SIZE);

        return compact('messages', 'historical', 'older', 'newer');
    }
}
