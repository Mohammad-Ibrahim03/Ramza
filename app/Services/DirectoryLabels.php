<?php

namespace App\Services;

use App\Models\Service;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

final class DirectoryLabels
{
    // These labels are display hints only. TalentDirectory checks active services in SQL.
    public static function categories(): Collection
    {
        $load = static fn () => Service::where('is_active', true)
            ->orderBy('category')->distinct()->pluck('category')->all();
        $store = config('cache.directory_labels');
        if (!in_array($store, ['directory_redis', 'file', 'array'], true)
            || ($store === 'directory_redis' && !extension_loaded('redis'))) {
            return collect($load());
        }

        $key = 'public:directory:categories:v1:'.app()->environment().':'.config('database.connections.mysql.database');
        try {
            return collect(Cache::memo($store)->flexible($key, [30, 120], $load, ['seconds' => 10]));
        } catch (\RedisException) {
            return collect($load());
        }
    }
}
