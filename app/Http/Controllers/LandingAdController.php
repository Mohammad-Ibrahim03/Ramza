<?php

namespace App\Http\Controllers;

use App\Models\LandingAd;
use App\Services\UploadScanner;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class LandingAdController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate(['ad_search' => 'nullable|string|max:140', 'ad_status' => 'nullable|in:live,scheduled,ended']);
        $query = LandingAd::query();
        match ($filters['ad_status'] ?? null) {
            'live' => $query->live(),
            'scheduled' => $query->where('starts_at', '>', now())->where(fn ($ads) => $ads->whereNull('ends_at')->orWhere('ends_at', '>', now())),
            'ended' => $query->where('ends_at', '<=', now()),
            default => null,
        };
        $search = trim($filters['ad_search'] ?? '');
        $ads = $query->when($search !== '', fn ($ads) => $ads->where(fn ($matches) => $matches
            ->where('title', 'like', '%'.$search.'%')->orWhere('sponsor_name', 'like', '%'.$search.'%')))
            ->orderBy('sort_order')->orderBy('id')->paginate(12)->withQueryString();

        if ($request->header('X-Ramza-Search') === 'results') {
            return response()->view('marketplace.partials.ads-results', compact('ads'))
                ->header('Cache-Control', 'private, no-store')->header('X-Ramza-Search', 'results');
        }

        return view('marketplace.admin', ['section' => 'ads', 'days' => 30, 'ads' => $ads]);
    }

    public function save(Request $request, UploadScanner $scanner, ?LandingAd $ad = null)
    {
        $data = $request->validate([
            'title' => 'required|string|max:140', 'sponsor_name' => 'required|string|max:120',
            'category' => 'required|string|max:70', 'target_url' => 'required|url:https|max:2048',
            'sort_order' => 'required|integer|min:0|max:65535',
            'starts_at' => 'nullable|date_format:Y-m-d\TH:i',
            'ends_at' => 'nullable|date_format:Y-m-d\TH:i',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048|dimensions:max_width=3000,max_height=3000',
        ]);
        foreach (['starts_at', 'ends_at'] as $field) {
            if (isset($data[$field])) {
                $data[$field] = \App\Support\LocalTime::fromInput($request, $field, $data[$field]);
            }
        }
        if (isset($data['starts_at'], $data['ends_at']) && $data['ends_at']->lte($data['starts_at'])) {
            throw ValidationException::withMessages(['ends_at' => 'Choose an end time after the start time.']);
        }
        $disk = Storage::disk('local');
        $path = null;
        if ($image = $request->file('image')) {
            $scanner->check($image);
            $path = $image->store('landing-ads', 'local');
            if (!$path) {
                throw ValidationException::withMessages(['image' => 'Could not store the image.']);
            }
        }
        unset($data['image']);
        try {
            $oldPath = DB::transaction(function () use ($ad, $data, $path) {
                $record = $ad?->exists ? LandingAd::lockForUpdate()->findOrFail($ad->id) : new LandingAd;
                $oldPath = $record->image_path;
                $record->fill($data);
                if ($path) {
                    $record->image_path = $path;
                }
                $record->save();

                return $oldPath;
            });
        } catch (\Throwable $error) {
            if ($path) $disk->delete($path);
            throw $error;
        }
        if ($path && $oldPath) $disk->delete($oldPath);

        return redirect()->route('admin.ads.index')->with('status', 'Ad saved.');
    }

    public function destroy(Request $request, LandingAd $ad)
    {
        $request->validate(['confirmation' => 'accepted']);
        $ad->delete();

        return redirect()->route('admin.ads.index')->with('status', 'Ad removed.');
    }

    public function image(Request $request, LandingAd $ad)
    {
        $now = now();
        $viewer = $request->user();
        abort_unless(($viewer?->is_active && $viewer->role === 'admin') ||
            ((!$ad->starts_at || $ad->starts_at->lte($now)) && (!$ad->ends_at || $ad->ends_at->gt($now))), 404);
        $disk = Storage::disk('local');
        abort_unless($ad->image_path && $disk->exists($ad->image_path), 404);

        if (in_array($request->query('w'), ['360', '720'], true)
            && ($thumb = \App\Support\ResponsiveImage::file($disk->path($ad->image_path), (int) $request->query('w')))) {
            return response()->file($thumb, ['Content-Type' => 'image/webp', 'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
        }

        return $disk->response($ad->image_path, headers: ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function impression(Request $request, LandingAd $ad)
    {
        $live = LandingAd::live()->whereKey($ad->id);
        abort_unless($live->exists(), 404);
        $key = 'ad-impression:'.$ad->id.':'.hash('sha256', $request->session()->getId());
        if (Cache::add($key, true, now()->addDay())) {
            $live->increment('impression_count');
        }

        return response()->noContent();
    }

    public function visit(LandingAd $ad)
    {
        abort_unless(LandingAd::live()->whereKey($ad->id)->increment('click_count'), 404);

        return redirect()->away($ad->target_url)->header('Cache-Control', 'no-store');
    }
}
