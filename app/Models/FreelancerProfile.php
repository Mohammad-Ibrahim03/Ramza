<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class FreelancerProfile extends Model
{
    use HasFactory;

    protected $table = 'freelancer_profiles';
    protected $guarded = ['id', 'profile_slug', 'status', 'created_at'];
    protected $primaryKey = 'user_id';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected static function booted(): void
    {
        static::creating(function (self $profile) {
            $profile->search_embedding = app(\App\Services\TalentIndex::class)->vector($profile);
        });
        static::updated(function (self $profile) {
            if ($profile->wasChanged(['headline', 'bio', 'skills'])) {
                $id = $profile->user_id;
                $profile->getConnection()->afterCommit(fn () => app(\App\Services\TalentIndex::class)->refresh($id));
            }
        });
        static::created(fn (self $profile) => $profile->assignSlug(User::whereKey($profile->user_id)->value('full_name')));
    }

    public function assignSlug(?string $name): void
    {
        $base = rtrim(substr(\Illuminate\Support\Str::slug($name ?? ''), 0, 64), '-') ?: 'creative';
        for ($i = 1; ; $i++) {
            try {
                $this->claimLink($base.($i === 1 ? '' : '-'.$i));
                return;
            } catch (\Illuminate\Database\UniqueConstraintViolationException) {
                continue;
            }
        }
    }

    public function claimLink(string $slug): void
    {
        \Illuminate\Support\Facades\DB::transaction(function () use ($slug) {
            $profile = self::whereKey($this->user_id)->lockForUpdate()->firstOrFail();
            $links = \Illuminate\Support\Facades\DB::table('profile_links');
            if (!(clone $links)->where('slug', $slug)->where('user_id', $this->user_id)->exists()) {
                $links->insert(['slug' => $slug, 'user_id' => $this->user_id]);
            }
            $profile->profile_slug = $slug;
            $profile->save();
        });
        $this->profile_slug = $slug;
        $this->syncOriginalAttribute('profile_slug');
    }

    protected function casts(): array
    {
        return ['skills' => 'array', 'search_embedding' => 'array', 'is_verified' => 'boolean'];
    }
}
