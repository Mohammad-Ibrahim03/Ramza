<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Message extends Model
{

    protected $table = 'messages';
    protected $guarded = ['id', 'status', 'created_at'];
    const UPDATED_AT = null;

    public function sender()
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    protected function casts(): array
    {
        return ['attachments' => 'array'];
    }
}
