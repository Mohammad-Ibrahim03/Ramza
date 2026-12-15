<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class Ticket extends Model
{
    use HasUuids;

    protected $table = 'tickets';
    protected $guarded = ['id', 'status', 'created_at'];
    public $timestamps = false;

    public function latestOpening(): ?AuditLog
    {
        return AuditLog::where('entity', 'ticket')->where('entity_id', $this->id)
            ->where('action', 'ticket.opened')->latest('id')->first();
    }

    public function wasResumed(): bool
    {
        return $this->status === 'resolved' && !$this->freelancer_share_cents
            && !$this->client_refund_cents && !$this->platform_cut_cents
            && AuditLog::where('entity', 'ticket')->where('entity_id', $this->id)
                ->whereIn('action', ['ticket.resumed', 'ticket.settled'])->latest('id')->value('action') === 'ticket.resumed';
    }

    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    protected function casts(): array
    {
        return ['resolve_by' => 'datetime', 'opened_at' => 'datetime'];
    }
}
