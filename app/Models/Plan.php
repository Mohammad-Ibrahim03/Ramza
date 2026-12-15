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

    public function enables(string $feature): bool
    {
        if ($this->price_cents <= 0) {
            return false;
        }

        return (bool) ($this->features[$feature] ?? in_array($feature, ['cv_lab', 'visibility_insights'], true));
    }

    public function briefLimit(): int
    {
        return $this->price_cents > 0 ? (int) ($this->features['brief_daily'] ?? 10) : 0;
    }

    public function upgradeBenefits(?self $current): array
    {
        $benefits = $this->features['benefits'] ?? [];
        if (!$current || $current->audience !== $this->audience || $current->price_cents >= $this->price_cents) {
            return [];
        }

        if (isset($this->features['extras']) || isset($current->features['extras'])) {
            $gains = array_diff($this->features['extras'] ?? [], $current->features['extras'] ?? []);
            if ($this->audience === 'freelancer') {
                if ($this->briefLimit() > $current->briefLimit()) {
                    $gains[] = $this->briefLimit().' AI briefs a day';
                }
                if ($this->boost_weight > $current->boost_weight) {
                    $gains[] = 'Discovery boost +'.$this->boost_weight;
                }
                if ($this->gives_badge && !$current->gives_badge) {
                    $gains[] = 'Badge for verified profiles';
                }
                $flags = ['cv_lab'=>'CV Lab with Word and PDF export', 'visibility_insights'=>'Profile insights', 'pulse_ai'=>'Project Pulse AI'];
            } else {
                if (($this->features['job_limit'] ?? PHP_INT_MAX) > ($current->features['job_limit'] ?? PHP_INT_MAX)) {
                    $gains[] = isset($this->features['job_limit']) ? $this->features['job_limit'].' active jobs' : 'Unlimited active jobs';
                }
                $flags = ['delivery_ai'=>'AI delivery review', 'compare_applicants'=>'AI applicant comparison'];
            }
            foreach ($flags as $key => $label) {
                if ($this->enables($key) && !$current->enables($key)) {
                    $gains[] = $label;
                }
            }

            return array_values(array_unique($gains));
        }

        return array_values(array_filter(array_diff($benefits, $current->features['benefits'] ?? []),
            fn ($line) => !str_starts_with($line, 'Everything in ')));
    }

    protected function casts(): array
    {
        return ['features' => 'array', 'gives_badge' => 'boolean'];
    }
}
