<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class Conversation extends Model
{
    use HasUuids;

    protected $table = 'conversations';
    protected $guarded = ['id', 'status', 'created_at'];
    const UPDATED_AT = null;

    public function client()
    {
        return $this->belongsTo(User::class, 'client_id');
    }

    public function freelancer()
    {
        return $this->belongsTo(User::class, 'freelancer_id');
    }

    // Old briefs keep their foreign keys, attachments and notification URLs.
    public function pairIds()
    {
        return self::where('client_id', $this->client_id)
            ->where('freelancer_id', $this->freelancer_id)->select('id');
    }

    public static function forPair(string $client, string $freelancer): self
    {
        $pair = ['client_id' => $client, 'freelancer_id' => $freelancer];

        return self::where($pair)->orderByRaw('brief_id IS NULL DESC')->latest('last_message_at')->orderByDesc('id')->first()
            ?? self::firstOrCreate($pair + ['brief_id' => null]);
    }

    public function latestMessage()
    {
        return $this->hasOne(Message::class)->latestOfMany(['created_at', 'id']);
    }

    public function counterpart(string $viewerId): User
    {
        return $this->client_id === $viewerId ? $this->freelancer : $this->client;
    }
}
