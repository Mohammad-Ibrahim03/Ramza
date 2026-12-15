<?php

namespace App\Support;

use App\Models\FreelancerProfile;
use Illuminate\Contracts\Routing\UrlRoutable;

final class ProfileUrl
{
    public static function remember(array $slugs): void
    {
        request()->attributes->set(self::class, $slugs + request()->attributes->get(self::class, []));
    }

    public static function preload(iterable $ids): void
    {
        $cache = request()->attributes->get(self::class, []);
        $missing = array_diff(collect($ids)->unique()->all(), array_keys($cache));
        if ($missing) {
            $slugs = FreelancerProfile::whereIn('user_id', $missing)->pluck('profile_slug', 'user_id')->all();
            request()->attributes->set(self::class, $cache + $slugs + array_fill_keys($missing, null));
        }
    }

    public static function to(mixed $parameters): string
    {
        $query = is_array($parameters) ? $parameters : [$parameters];
        $owner = array_shift($query);
        $id = $owner instanceof UrlRoutable ? $owner->getRouteKey() : $owner;
        self::preload([$id]);
        $slug = request()->attributes->get(self::class)[$id] ?? null;

        return $slug ? route('talent.short', [$slug] + $query) : route('talent.show', [$id] + $query);
    }
}
