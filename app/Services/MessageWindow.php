<?php

namespace App\Services;

use App\Models\Conversation;
use App\Models\Message;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;

final class MessageWindow
{
    private const SIZE = 30;

    /** @return array{messages: Paginator, historical: bool, older: ?int, newer: ?int} */
    public function read(Request $request, Conversation $conversation): array
    {
        $history = Message::where('conversation_id', $conversation->id);
        $older = $newer = null;
        $historical = false;
        if ($request->query->has('message')) {
            $raw = $request->query('message');
            $target = $request->integer('message');
            abort_unless(is_string($raw) && (string) $target === $raw && $target > 0, 404);
            // Start at the notification, using the (conversation_id, id) index.
            $batch = (clone $history)->where('id', '>=', $target)->orderBy('id')->limit(self::SIZE + 1)->get();
            abort_unless($batch->first()?->id === $target, 404);
            if (! $request->query->has('page') && $batch->count() > self::SIZE) {
                $historical = true;
                $newer = $batch->pop()->id;
                $older = (clone $history)->where('id', '<', $target)->latest('id')->limit(self::SIZE)->pluck('id')->last();
                $messages = new Paginator($batch->reverse()->values(), self::SIZE, 1);

                return compact('messages', 'historical', 'older', 'newer');
            }
        }

        $messages = $history->latest('id')->simplePaginate(self::SIZE);

        return compact('messages', 'historical', 'older', 'newer');
    }
}
