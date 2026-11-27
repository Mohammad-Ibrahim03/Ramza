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

    public function latestMessage()
    {
        return $this->hasOne(Message::class)->latestOfMany();
    }

    public function counterpart(string $viewerId): User
    {
        return $this->client_id === $viewerId ? $this->freelancer : $this->client;
    }
}
