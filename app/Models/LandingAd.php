<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class LandingAd extends Model
{
    use SoftDeletes;

    public $timestamps = false;
    protected $fillable = ['title', 'sponsor_name', 'category', 'target_url', 'sort_order', 'starts_at', 'ends_at'];

    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'ends_at' => 'datetime'];
    }

    public function scopeLive(Builder $query): Builder
    {
        $now = now();

        return $query->where(fn (Builder $ads) => $ads->whereNull('starts_at')->orWhere('starts_at', '<=', $now))
            ->where(fn (Builder $ads) => $ads->whereNull('ends_at')->orWhere('ends_at', '>', $now));
    }
}
