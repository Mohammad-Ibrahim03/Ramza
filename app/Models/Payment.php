<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class Payment extends Model
{
    use HasUuids;

    protected $table = 'payments';
    protected $guarded = ['id', 'status', 'created_at'];
    const UPDATED_AT = null;
}
