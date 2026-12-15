<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Plan extends Model
{
    use HasFactory;

    protected $table = 'plans';
    protected $guarded = ['id', 'status', 'created_at'];
    public $timestamps = false;

    public function scopeAvailable($query)
    {
        return $query->whereNull('plans.deleted_at');
    }

    public function upgradeBenefits(?self $current): array
    {
        $benefits = $this->features['benefits'] ?? [];
        if (!$current || $current->audience !== $this->audience || $current->price_cents >= $this->price_cents) {
            return [];
        }
        if ($current->code === 'freelancer-free' && $this->code === 'freelancer-pro') {
            return ['CV Lab with Word and PDF export', '30 AI briefs a day', 'Project Pulse AI for deadlines and payments', 'Profile insights and our strongest discovery boost'];
        }

        return array_values(array_filter(array_diff($benefits, $current->features['benefits'] ?? []),
            fn ($line) => !str_starts_with($line, 'Everything in ')));
    }

    protected function casts(): array
    {
        return ['features' => 'array', 'gives_badge' => 'boolean'];
    }
}
