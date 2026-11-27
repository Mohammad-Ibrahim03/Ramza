<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Plan extends Model
{
    use HasFactory;

    protected $table = 'plans';
    protected $guarded = ['id', 'status', 'created_at'];
    public $timestamps = false;

    public function scopeAvailable($query)
    {
        return $query->whereNull('plans.deleted_at');
    }

    protected function casts(): array
    {
        return ['features' => 'array', 'gives_badge' => 'boolean'];
    }
}
