<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

class JobOpening extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    protected $table = 'job_openings';
    protected $guarded = ['id', 'status', 'created_at'];
    protected $casts = ['opening_details' => 'array'];
    const UPDATED_AT = null;

    public function company()
    {
        return $this->belongsTo(ClientProfile::class, 'client_id', 'user_id');
    }

    public function applications()
    {
        return $this->hasMany(JobApplication::class);
    }

    public function employer()
    {
        return $this->belongsTo(User::class, 'client_id');
    }
}
