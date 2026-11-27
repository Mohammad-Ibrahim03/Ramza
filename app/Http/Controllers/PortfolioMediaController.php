<?php

namespace App\Http\Controllers;

use App\Models\PortfolioItem;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PortfolioMediaController extends Controller
{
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
