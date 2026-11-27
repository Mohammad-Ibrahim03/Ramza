<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class Review extends Model
{
    use HasUuids;

    protected $table = 'reviews';
    protected $guarded = ['id', 'status', 'created_at'];
    const UPDATED_AT = null;

    protected function casts(): array
    {
        return ['comment_hidden_at' => 'datetime'];
    }
}
