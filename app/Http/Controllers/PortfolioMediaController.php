<?php

namespace App\Http\Controllers;

use App\Models\PortfolioItem;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PortfolioMediaController extends Controller
{
    public function landingReel(string $reel)
    {
        abort_unless(array_key_exists($reel, config('landing-reels')), 404);
        $path = public_path('demo-media/'.$reel.'.webm');
        abort_unless(is_file($path), 404);

        return response()->file($path, ['Content-Type' => 'video/webm', 'Cache-Control' => 'public, max-age=3600']);
    }

    public function reel(Request $request, PortfolioItem $item)
    {
        $viewer = $request->user();
        $isOwner = $viewer?->is_active && $viewer->id === $item->freelancer_id;
        abort_unless($item->hasLocalVideo() && ($item->is_public || $isOwner) &&
            User::whereKey($item->freelancer_id)->where('is_active', true)->exists(), 404);

        if ($item->storage_path) {
            $disk = Storage::disk('local');
            abort_unless($disk->exists($item->storage_path), 404);
            return response()->file($disk->path($item->storage_path), [
                'Content-Type' => $disk->mimeType($item->storage_path),
                'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff',
            ]);
        }
        $path = public_path(ltrim($item->media_url, '/'));
        abort_unless(is_file($path), 404);

        return response()->file($path, ['Content-Type' => 'video/webm', 'Cache-Control' => 'private, no-store']);
    }

    public function cover(Request $request, PortfolioItem $item)
    {
        $path = $item->getRawOriginal('cover_url');
        abort_unless(str_starts_with($path ?? '', 'portfolio/blocks/') &&
            ($item->is_public || $request->user()?->id === $item->freelancer_id) &&
            User::whereKey($item->freelancer_id)->where('is_active', true)->exists(), 404);

        return Storage::disk('local')->response($path, headers: [
            'Cache-Control'=>'private, no-store', 'X-Content-Type-Options'=>'nosniff',
        ]);
    }

    public function show(Request $request, PortfolioItem $item)
    {
        $viewer = $request->user();
        $isOwner = $viewer?->is_active && $viewer->id === $item->freelancer_id;
        abort_unless($item->media_kind === 'image' && ($item->is_public || $isOwner) && $item->storage_path &&
            User::whereKey($item->freelancer_id)->where('is_active', true)->exists(), 404);

        return Storage::disk('local')->response($item->storage_path, headers: [
            'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
