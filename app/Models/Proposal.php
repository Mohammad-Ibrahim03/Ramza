<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class Proposal extends Model
{
    use HasUuids;

    protected $table = 'proposals';
    protected $guarded = ['id', 'status', 'created_at'];
    const UPDATED_AT = null;

    public function invoice()
    {
        return $this->hasOne(Invoice::class);
    }

    public function service()
    {
        return $this->belongsTo(Service::class);
    }

    public function project()
    {
        return $this->hasOne(Project::class);
    }

    public function displayTitle(): string
    {
        $title = data_get($this->requirements, '0.title');
        if (is_string($title) && trim($title) !== '') {
            return $title;
        }
        $task = (string) data_get($this->requirements, '0.task', '');
        $task = preg_replace('/^PR-[A-Z]?\d+\s*(?:[|·–-]\s*)?/u', '', $task);

        return $task ? \Illuminate\Support\Str::limit($task, 100) : 'Untitled project';
    }

    protected function casts(): array
    {
        return ['requirements' => 'array', 'deadline_at' => 'datetime', 'no_use_agreement_at' => 'datetime'];
    }
}
