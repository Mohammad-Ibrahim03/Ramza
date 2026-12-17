<?php

namespace App\Support;

use App\Models\PortfolioItem;
use Illuminate\Support\Str;

final class SearchMetadata
{
    // Ignore attribution without allowing arbitrary searches into the index.
    public static function directoryFilters(array $query): bool
    {
        foreach (array_keys($query) as $key) {
            if (!in_array($key, ['page', 'gclid', 'fbclid', 'msclkid'], true)
                && !str_starts_with((string) $key, 'utm_')) {
                return true;
            }
        }

        return false;
    }

    public static function summary(string $text): string
    {
        return Str::limit(Str::squish(strip_tags($text)), 160);
    }

    public static function workImage(PortfolioItem $work): ?string
    {
        if ($work->media_kind === 'image' && $work->storage_path) {
            return route('portfolio.media', $work);
        }

        $path = $work->media_kind === 'image' ? $work->media_url : $work->cover_url;
        // Only advertise images served by the platform.
        if ($path === route('portfolio.cover', $work, absolute: false)) {
            return url($path);
        }
        if (is_string($path) && preg_match('~^/(?:demo-media|images)/(?:[\w-]+/)*[\w.-]+\.(?:png|jpe?g|webp|avif)$~iD', $path)) {
            return url($work->coverPreview($path));
        }

        return null;
    }

    public static function breadcrumbs(array $trail): array
    {
        $items = [];
        foreach ($trail as [$name, $url]) {
            $items[] = ['@type' => 'ListItem', 'position' => count($items) + 1,
                'name' => $name, 'item' => $url];
        }

        return ['@type' => 'BreadcrumbList', 'itemListElement' => $items];
    }
}
