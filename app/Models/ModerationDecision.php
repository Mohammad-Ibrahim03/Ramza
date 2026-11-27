<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ModerationDecision extends Model
{
    public const REVIEW_ACTIONS = [
        'hide_comment' => 'Hide comment',
        'restore_comment' => 'Restore comment',
        'dismissed' => 'Dismiss report',
    ];
    public const DELETION_ACTIONS = [
        'in_review' => 'In review',
        'retention_review' => 'Needs retention review',
        'approved' => 'Approved for deletion',
        'deleted' => 'Account deleted',
        'declined' => 'Declined',
    ];

    protected $primaryKey = 'audit_log_id';
    public $incrementing = false;
    public $timestamps = false;
    protected $fillable = ['audit_log_id', 'moderator_id', 'decision', 'note', 'decided_at'];

    protected function casts(): array
    {
        return ['decided_at' => 'datetime'];
    }

    public function label(): string
    {
        return ['hide_comment' => 'Comment hidden', 'restore_comment' => 'Comment restored', 'dismissed' => 'Dismissed'][$this->decision]
            ?? self::DELETION_ACTIONS[$this->decision];
    }
}
