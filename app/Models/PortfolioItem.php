<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

class PortfolioItem extends Model
{
    use HasUuids, SoftDeletes;
    use HasFactory;

    protected $table = 'portfolio_items';
    protected $attributes = ['is_public' => true];
    protected $guarded = ['id', 'status', 'created_at'];
    const UPDATED_AT = null;

    public function scopeForDisplay(\Illuminate\Database\Eloquent\Builder $query, string $layout)
    {
        // Negative positions are curated slots. Other positions belong to legacy work.
        if ($layout === 'selected') {
            $query->orderByRaw('LEAST(position, 0)');
        } elseif ($layout === 'mosaic') {
            // A hidden or deleted first pick must yield to the next public pick.
            $lead = (clone $query)->where('is_public', true)->where('position', '<', 0)
                ->orderBy('position')->latest('created_at')->orderByDesc('id')->value('id');
            if ($lead) {
                $query->orderByRaw('CASE WHEN id = ? THEN 0 ELSE 1 END', [$lead]);
            }
        }

        return $query->latest('created_at')->orderByDesc('id');
    }

    protected static function booted(): void
    {
        static::created(function (self $work) {
            if ($work->is_public) {
                $work->refreshTalentIndex();
            }
        });
        static::updated(function (self $work) {
            if ($work->wasChanged('is_public') || ($work->is_public && $work->wasChanged(['title', 'deleted_at']))) {
                $work->refreshTalentIndex();
            }
        });
        static::deleted(function (self $work) {
            if ($work->is_public) {
                $work->refreshTalentIndex();
            }
        });
    }

    private function refreshTalentIndex(): void
    {
        $id = $this->freelancer_id;
        $this->getConnection()->afterCommit(fn () => app(\App\Services\TalentIndex::class)->refresh($id));
    }

    public function service(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function blocks()
    {
        return $this->hasMany(PortfolioBlock::class)->orderBy('position')->orderBy('id');
    }

    public function reactions(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Reaction::class, 'portfolio_item_id');
    }

    protected function casts(): array
    {
        return ['is_public' => 'boolean'];
    }

    public function coverPreview(?string $url): ?string
    {
        if ($url && preg_match('~^/demo-media/ibrahim-(?:amman|coffee|ceramics|editing)\.jpg$~D',$url)) {
            return substr($url,0,-3).'webp';
        }
        return $url;
    }

    public function getCoverUrlAttribute(?string $value): ?string
    {
        return str_starts_with($value ?? '', 'portfolio/blocks/')
            ? route('portfolio.cover', $this, absolute: false) : $value;
    }

    public function hasLocalVideo(): bool
    {
        return $this->isDemoReel() || ($this->media_kind === 'video_embed' && filled($this->storage_path));
    }

    public function isDemoReel(): bool
    {
        return $this->media_kind === 'video_embed'
            && preg_match('~^/demo-media/[a-z-]+\.webm$~D', $this->media_url ?? '') === 1;
    }
}
