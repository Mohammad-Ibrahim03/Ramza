<?php

namespace App\Http\Controllers;

use App\Models\PortfolioItem;
use App\Models\User;
use App\Support\SearchMetadata;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SitemapController extends Controller
{
    public function __invoke(): StreamedResponse
    {
        return response()->stream(function () {
            echo '<?xml version="1.0" encoding="UTF-8"?>';
            echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">';
            $emit = static function (string $url, ?string $image = null): void {
                echo '<url><loc>'.htmlspecialchars($url, ENT_XML1, 'UTF-8').'</loc>';
                if ($image) {
                    echo '<image:image><image:loc>'.htmlspecialchars($image, ENT_XML1, 'UTF-8').'</image:loc></image:image>';
                }
                echo '</url>';
            };
            foreach (['landing', 'about', 'terms', 'talent.index', 'applications.create'] as $name) {
                $emit(route($name));
            }

            $owners = User::where('role', 'freelancer')->where('is_active', true)
                ->join('freelancer_profiles as fp', 'fp.user_id', '=', 'users.id')
                ->whereNotNull('fp.profile_slug')->select('users.id', 'fp.profile_slug');
            foreach ($owners->lazyById(500, 'users.id', 'id') as $owner) {
                $emit(route('talent.short', $owner->profile_slug));
                $emit(route('talent.short', [$owner->profile_slug, 'section' => 'portfolio']));
            }
            $works = PortfolioItem::where('is_public', true)
                ->joinSub($owners, 'owners', 'owners.id', '=', 'portfolio_items.freelancer_id')
                ->select(['portfolio_items.id', 'owners.profile_slug', 'media_kind', 'storage_path', 'media_url', 'cover_url']);
            foreach ($works->lazyById(500, 'portfolio_items.id', 'id') as $work) {
                $emit(route('talent.short', [$work->profile_slug, 'section' => 'portfolio', 'work' => $work->id]),
                    SearchMetadata::workImage($work));
            }
            echo '</urlset>';
        }, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}
