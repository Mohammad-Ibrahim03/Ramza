<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class Deliverable extends Model
{
    use HasUuids;

    protected $table = 'deliverables';
    protected $guarded = ['id', 'status', 'created_at'];
    public $timestamps = false;

    public function project()
    {
        return $this->belongsTo(Project::class);
    }
}
