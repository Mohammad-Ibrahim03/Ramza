<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class Invoice extends Model
{
    use HasUuids;

    protected $table = 'invoices';
    protected $guarded = ['id', 'status', 'created_at'];
    public $timestamps = false;

    public function proposal()
    {
        return $this->belongsTo(Proposal::class);
    }

    protected function casts(): array
    {
        return ['terms_snapshot' => 'array'];
    }
}
