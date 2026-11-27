<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class JobApplication extends Model
{
    use HasUuids;

    protected $table = 'job_applications';
    protected $guarded = ['id', 'status', 'created_at'];
    const UPDATED_AT = null;

    public function freelancer()
    {
        return $this->belongsTo(User::class, 'freelancer_id');
    }
}
