<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Application extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'applications';
    protected $guarded = ['id', 'status', 'created_at'];
    public $timestamps = false;

    protected function casts(): array
    {
        return ['documents' => 'array', 'ai_result' => 'array', 'due_at' => 'datetime', 'barred_until' => 'datetime',
            'submitted_at' => 'datetime', 'decided_at' => 'datetime'];
    }
}
