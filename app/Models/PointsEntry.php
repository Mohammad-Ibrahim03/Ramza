<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PointsEntry extends Model
{

    protected $table = 'points_ledger';
    protected $guarded = ['id', 'status', 'created_at'];
    const UPDATED_AT = null;
}
