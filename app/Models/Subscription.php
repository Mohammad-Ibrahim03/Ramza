<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class Subscription extends Model
{
    use HasUuids;

    protected $table = 'subscriptions';
    protected $guarded = ['id', 'status', 'created_at'];
    const UPDATED_AT = null;

    public static function paidPlan(string $userId, string $audience): ?Plan
    {
        return Plan::where('audience', $audience)->where('price_cents', '>', 0)
            ->whereIn('id', self::where('user_id', $userId)->where('status', 'active')
                ->where('current_period_end', '>', now())->select('plan_id'))
            ->orderByDesc('price_cents')->first();
    }

    public static function allowsBriefAssistant(string $userId): bool
    {
        return self::paidPlan($userId, 'freelancer') !== null;
    }

    public static function hasActivePaidPlan(string $userId): bool
    {
        return self::where('user_id', $userId)
            ->where('status', 'active')
            ->where('current_period_end', '>', now())
            ->whereIn('plan_id', Plan::where('price_cents', '>', 0)->select('id'))
            ->exists();
    }

    public static function currentStripe(string $userId): ?self
    {
        return self::where('user_id', $userId)->where('provider_ref', 'like', 'sub\_%')
            ->whereIn('status', ['active', 'past_due'])->latest()->first();
    }

    protected function casts(): array
    {
        return ['current_period_end' => 'datetime', 'cancel_at_period_end' => 'boolean'];
    }
}
