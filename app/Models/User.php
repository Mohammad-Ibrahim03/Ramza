<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, HasUuids, Notifiable;

    const UPDATED_AT = null;

    public static function demoPortraitFor(string $email): ?string
    {
        if (!preg_match('/^([a-z]+)@sanaa\.test$/D', $email, $matches)) {
            return null;
        }
        $path = 'demo-media/portraits/'.$matches[1].'.webp';

        return is_file(public_path($path)) ? asset($path) : null;
    }

    public function portraitUrl(): ?string
    {
        if (\App\Support\DisplayPreferences::read($this)['use_initials'] ?? false) {
            return null;
        }

        return Storage::disk('local')->exists('account-avatars/'.$this->id)
            ? route('account.avatar', $this)
            : self::demoPortraitFor($this->email);
    }

    public function companyJobPlan(): ?Plan
    {
        if ($this->role !== 'client') {
            return null;
        }

        return Plan::where('audience', 'company')
            ->whereExists(ClientProfile::whereKey($this->id)->select('user_id')->toBase())
            ->whereIn('id', Subscription::where('active_user_id', $this->id)
                ->where('current_period_end', '>', now())->select('plan_id'))
            ->orderByDesc('price_cents')->orderByDesc('id')->first();
    }

    public function canBrowseJobs(): bool
    {
        if ($this->role === 'client' && $this->relationLoaded('clientProfile') && $this->clientProfile === null) {
            return false;
        }

        return $this->role === 'freelancer' || once(fn () => $this->companyJobPlan() !== null);
    }

    public function companyCoverUrl(): ?string
    {
        return $this->role === 'client' && Storage::disk('local')->exists('account-covers/'.$this->id)
            ? route('account.cover', $this)
            : null;
    }

    protected $fillable = ['full_name', 'email', 'password', 'country'];
    protected $hidden = ['password_hash', 'remember_token', 'role_signature', 'staff_mfa', 'member_details', 'member_views', 'member_slug'];

    protected function getAttributesForInsert(): array
    {
        // Laravel has assigned the UUID at this point. Never re-sign on update.
        $this->role_signature = \App\Services\RoleIntegrity::sign($this->id, $this->role);

        return parent::getAttributesForInsert();
    }

    protected function casts(): array
    {
        return ['password_hash' => 'hashed', 'is_active' => 'boolean', 'email_verified_at' => 'datetime', 'member_details'=>'array'];
    }

    public function getAuthPasswordName(): string
    {
        return 'password_hash';
    }

    public function setPasswordAttribute(string $password): void
    {
        $this->setAttribute('password_hash', $password);
    }

    public function clientProfile()
    {
        return $this->hasOne(ClientProfile::class, 'user_id');
    }

    public function profileName(): string
    {
        return $this->role === 'client'
            ? (trim((string) $this->clientProfile?->company_name) ?: $this->full_name)
            : $this->full_name;
    }

    public function getNameAttribute(): string
    {
        return $this->full_name;
    }

    public function freelancerProfile()
    {
        return $this->hasOne(FreelancerProfile::class);
    }

}
