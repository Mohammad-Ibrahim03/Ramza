<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditLog extends Model
{

    protected $table = 'audit_logs';
    protected $guarded = ['id', 'status', 'created_at'];
    const UPDATED_AT = null;

    public function moderationDecision(): HasOne
    {
        return $this->hasOne(ModerationDecision::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    protected function casts(): array
    {
        return ['details' => 'array'];
    }
}
