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

    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    protected function casts(): array
    {
        return ['resolve_by' => 'datetime', 'opened_at' => 'datetime'];
    }
}
