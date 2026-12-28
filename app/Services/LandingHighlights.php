<?php

namespace App\Services;

use App\Models\PortfolioItem;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

final class LandingHighlights
{
    public function reels(): array
    {
        $reels = config('landing-reels');
        $works = PortfolioItem::withTrashed()
            ->join('users as u', 'u.id', '=', 'portfolio_items.freelancer_id')
            ->join('freelancer_profiles as f', 'f.user_id', '=', 'u.id')
            ->whereIn('portfolio_items.id', array_column($reels, 'work_id'))
            ->get(['portfolio_items.*', 'f.profile_slug', 'u.full_name', 'u.is_active', 'u.role'])
            ->keyBy('id');

        foreach ($reels as $slug => $reel) {
            $item = $works->get($reel['work_id']);
            if (!$item) {
                continue; // Standalone demo installations without the optional portfolio seed.
            }
            if ($item->trashed() || !$item->is_public || !$item->is_active || $item->role !== 'freelancer'
                || !$item->isDemoReel() || $item->media_url !== "/demo-media/$slug.webm" || $item->storage_path) {
                unset($reels[$slug]);
                continue;
            }
            $reels[$slug]['title'] = $item->title;
            $reels[$slug]['creator'] = $item->full_name;
            $reels[$slug]['profile'] = route('talent.short', [$item->profile_slug, 'section'=>'overview'], false);
            $reels[$slug]['project'] = route('talent.short', [
                $item->profile_slug, 'section' => 'portfolio', 'work' => $item->id,
            ], false);
            $reels[$slug]['video'] = route('portfolio.reel', $item, false);
        }

        return $reels;
    }

    public function warm(): void
    {
        if (!Cache::has('landing:star-work:v2')) {
            $this->starWork();
        }
        $week = now('UTC')->startOfWeek(\Carbon\CarbonInterface::MONDAY);
        if (!Cache::has('landing:popular-work:'.$week->toDateString())) {
            $this->popularWork();
        }
    }

    public function starWork(): \Illuminate\Support\Collection
    {
        $public = PortfolioItem::where('is_public', true)->where('media_kind', 'image')
            ->whereIn('freelancer_id', User::where('role','freelancer')->where('is_active', true)->select('id'));
        $ids = Cache::remember('landing:star-work:v2', 300, function () use ($public) {
            $views = DB::table('analytics_events')->where('event', 'page_view')->whereNotNull('props->work_id')
                ->selectRaw("JSON_UNQUOTE(JSON_EXTRACT(props, '$.work_id')) AS work_id, COUNT(DISTINCT session_id) AS opens")->groupBy('work_id');
            $likes = DB::table('reactions')->whereNotNull('portfolio_item_id')
                ->selectRaw('portfolio_item_id, COUNT(*) as likes')->groupBy('portfolio_item_id');
            // Weight engagement by reach and damp very small samples.
            return (clone $public)->joinSub($likes,'l','portfolio_items.id','=','l.portfolio_item_id')
                ->leftJoinSub($views,'v','portfolio_items.id','=','v.work_id')
                ->orderByRaw('COALESCE(opens,0) * likes / (COALESCE(opens,0) + likes + 10) DESC')
                ->orderByDesc('likes')->orderBy('portfolio_items.id')->limit(3)
                ->get(['portfolio_items.id','opens','likes'])->keyBy('id')->toArray();
        });
        $items = $public->whereKey(array_keys($ids))->get()->keyBy('id');
        return collect($ids)->map(function ($stats,$id) use ($items) {
            $item = $items->get($id);
            if ($item) {
                $item->opens = $stats['opens'];
                $item->likes = $stats['likes'];
            }
            return $item;
        })->filter()->values();
    }

    public function popularWork(): \Illuminate\Support\Collection
    {
        $week = now('UTC')->startOfWeek(\Carbon\CarbonInterface::MONDAY);
        $key = 'landing:popular-work:'.$week->toDateString();
        $publicWork = PortfolioItem::query()->where('is_public', true)
            ->whereIn('freelancer_id', User::where('role', 'freelancer')->where('is_active', true)->select('id'));
        $ranking = Cache::get($key);

        if ($ranking === null) {
            $ranking = (clone $publicWork)->whereHas('reactions')->withCount('reactions')
                ->orderByDesc('reactions_count')->latest()->orderBy('id')->limit(10)
                ->get(['id', 'created_at'])->pluck('reactions_count', 'id')->all();

            if ($ranking !== [] && !Cache::add($key, $ranking, $week->copy()->addWeek())) {
                $ranking = Cache::get($key, $ranking);
            }
        }

        // Apply current visibility even when the order came from the weekly snapshot.
        $items = $publicWork->whereKey(array_keys($ranking))->get()->keyBy('id');

        return collect($ranking)->map(function ($count, $id) use ($items) {
            $item = $items->get($id);
            $item?->setAttribute('reactions_count', $count);

            return $item;
        })->filter()->values();
    }
}
