<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class Brief extends Model
{
    use HasUuids;

    protected $table = 'briefs';
    protected $guarded = ['id', 'status', 'created_at'];
    const UPDATED_AT = null;

    protected function casts(): array
    {
        return ['ai_extracted' => 'array', 'matches' => 'array', 'embedding' => 'array'];
    }
}
