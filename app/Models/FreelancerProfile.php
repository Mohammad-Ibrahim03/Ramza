<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class FreelancerProfile extends Model
{
    use HasFactory;

    protected $table = 'freelancer_profiles';
    protected $guarded = ['id', 'status', 'created_at'];
    protected $primaryKey = 'user_id';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected function casts(): array
    {
        return ['skills' => 'array', 'search_embedding' => 'array', 'is_verified' => 'boolean'];
    }
}
