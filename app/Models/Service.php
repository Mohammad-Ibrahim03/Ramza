<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Service extends Model
{
    use HasFactory;

    protected $table = 'services';
    protected $guarded = ['id', 'status', 'created_at'];
    public $timestamps = false;

    protected function casts(): array
    {
        return ['pricing_rules' => 'array', 'is_active' => 'boolean'];
    }
}
