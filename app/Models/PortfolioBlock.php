<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\SoftDeletes;

class PortfolioBlock extends Model
{
    use HasUuids, SoftDeletes;

    protected $fillable = ['type','storage_path','content','metadata','position'];
    protected $casts = ['metadata'=>'array'];

    public function item()
    {
        return $this->belongsTo(PortfolioItem::class, 'portfolio_item_id');
    }
}
