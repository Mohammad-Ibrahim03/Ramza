<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Project extends Model
{
    public const NONPAYMENT_HOURS = 72;

    public const STATUS_LABELS = [
        'awaiting_deposit' => 'Deposit due',
        'in_progress' => 'In progress',
        'delivered' => 'Delivered',
        'awaiting_final_payment' => 'Balance due',
        'released' => 'Review window',
        'completed' => 'Completed',
        'disputed' => 'Disputed',
        'cancelled' => 'Cancelled',
    ];

    use HasUuids;

    protected $table = 'projects';
    protected $guarded = ['id', 'status', 'created_at'];
    public $timestamps = false;

    public function proposal(): BelongsTo
    {
        return $this->belongsTo(Proposal::class);
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(User::class, 'client_id');
    }

    public function freelancer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'freelancer_id');
    }

    public function scopeForParticipant(Builder $projects, string $userId): Builder
    {
        return $projects->where(fn (Builder $query) => $query->where('client_id', $userId)
            ->orWhere('freelancer_id', $userId));
    }

    public function scopeNewestApproved(Builder $projects): Builder
    {
        return $projects->orderByDesc(Proposal::select('approved_at')->whereColumn('proposals.id', 'projects.proposal_id'))
            ->orderByDesc('projects.id');
    }

    public function workflowStage(): int
    {
        return match ($this->status) {
            'awaiting_deposit' => 0,
            'in_progress' => 1,
            'delivered' => 2,
            'awaiting_final_payment' => 3,
            'released' => 4,
            'disputed' => $this->final_paid_at ? 4 : ($this->delivered_at ? 3 : 1),
            'completed' => 5,
            default => -1,
        };
    }

    public function canDispute(): bool
    {
        return in_array($this->status, ['in_progress', 'awaiting_final_payment'], true)
            || ($this->status === 'released' && $this->objection_ends_at?->isFuture());
    }

    public function canDisputeNonpayment(): bool
    {
        return $this->status === 'awaiting_final_payment' && $this->delivered_at
            && $this->delivered_at->copy()->addHours(self::NONPAYMENT_HOURS)->lte(now());
    }

    public function canReview(): bool
    {
        return $this->final_paid_at !== null && in_array($this->status, ['released', 'completed'], true);
    }

    public function canReceiveTip(): bool
    {
        return $this->canReview() && ($this->status === 'completed' || $this->client_completed_at !== null);
    }

    public function checklistRequirements(): array
    {
        return collect($this->proposal->invoice?->terms_snapshot['requirements'] ?? $this->proposal->requirements ?? [])
            ->pluck('task')->filter(fn ($task) => is_string($task))
            ->flatMap(fn (string $task) => preg_split('/\R/u', $task) ?: [])
            ->map('trim')->filter(fn (string $task) => $task !== '')->values()->all();
    }

    protected function casts(): array
    {
        return ['deadline_at' => 'datetime', 'objection_ends_at' => 'datetime', 'delivered_at' => 'datetime', 'final_paid_at' => 'datetime', 'client_completed_at' => 'datetime',
            'completed_requirements' => 'array'];
    }
}
