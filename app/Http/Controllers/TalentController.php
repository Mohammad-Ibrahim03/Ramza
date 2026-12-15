<?php

namespace App\Http\Controllers;

use App\Models\Brief;
use App\Models\LandingAd;
use App\Models\FreelancerProfile;
use App\Models\Plan;
use App\Models\PortfolioItem;
use App\Models\Project;
use App\Models\Review;
use App\Models\Service;
use App\Models\User;
use App\Services\Ai\AiProvider;
use App\Services\ScopePricing;
use App\Services\TalentRanking;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

class TalentController extends Controller
{
    public function home()
    {
        $talent = DB::table('v_find_talent')->orderByDesc('rank_score')->limit(3)->get([
            'user_id', 'full_name', 'headline', 'city', 'rank', 'rating_avg', 'boost', 'has_badge',
        ]);
        $this->attachPortraits($talent);

        return view('marketplace.landing', [
            'services' => Service::where('is_active', true)->get(['id','category','name','min_price_cents']),
            'talent' => $talent,
            'plans' => Plan::available()->orderBy('price_cents')->get(),
            'reels' => config('landing-reels'),
            'stars' => $this->starWork(),
            'popularWork' => $this->popularWork(),
            'ads' => LandingAd::live()->orderBy('sort_order')->orderBy('id')->get(['id', 'title', 'sponsor_name', 'category', 'image_path']),
        ]);
    }

    private function starWork(): \Illuminate\Support\Collection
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

    private function popularWork(): \Illuminate\Support\Collection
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

    public function index(Request $request, AiProvider $ai, ScopePricing $pricing, TalentRanking $ranking)
    {
        $filters = Validator::make($request->query(), ['name' => 'nullable|string|max:120', 'description' => 'nullable|string|max:3000', 'deadline_days' => 'nullable|integer|min:1|max:365', 'category' => 'nullable|string|max:80', 'verified' => 'nullable|boolean', 'sort' => 'nullable|in:rank,rating']);
        if ($filters->fails() && !$request->expectsJson()) {
            return redirect()->route('talent.index')->withErrors($filters);
        }
        $data = $filters->validate();
        $query = DB::table('v_find_talent')->select('user_id', 'full_name', 'headline', 'city', 'rank', 'rating_avg', 'boost', 'has_badge', 'rank_score');
        if (filled($data['name'] ?? null)) {
            // Treat wildcard characters as literal parts of a name.
            $name = strtr(preg_replace('/\s+/u', ' ', trim($data['name'])), ['!'=>'!!','%'=>'!%','_'=>'!_']);
            $query->whereRaw("LOWER(full_name) LIKE LOWER(?) ESCAPE '!'", ['%'.$name.'%']);
        }
        if (!empty($data['category'])) {
            $query->whereExists(function ($query) use ($data) {
                $query->selectRaw('1')->from('freelancer_services')->join('services', 'services.id', '=', 'freelancer_services.service_id')
                    ->whereColumn('freelancer_services.freelancer_id', 'v_find_talent.user_id')
                    ->where('services.is_active', true)
                    ->where('services.category', $data['category']);
            });
        }
        if (!empty($data['verified'])) {
            $query->where('has_badge', true);
        }
        $brief = null;
        $recommendations = collect();
        if (!empty($data['description'])) {
            $brief = $ai->understand($data['description']);
            $brief['timeline_days'] = $data['deadline_days'] ?? $brief['days'];
            $service = Service::find($brief['service_id']);
            $brief['estimated_min_price'] = $service ? $pricing->minimum($service, $brief) : null;
            if ($service && empty($data['category'])) {
                $query->whereExists(function ($query) use ($service) {
                    $query->selectRaw('1')->from('freelancer_services')
                        ->whereColumn('freelancer_services.freelancer_id', 'v_find_talent.user_id')
                        ->where('service_id', $service->id);
                });
            }
            $embedding = $ai->embedding($data['description']);
            $byRating = ($data['sort'] ?? 'rank') === 'rating';
            $candidates = $query->addSelect('search_embedding')->orderByDesc('rank_score')->orderBy('user_id')->limit(300);
            if ($byRating) {
                // Preserve the same shortlist, but only decode vectors for the 24 returned candidates.
                $candidates = DB::query()->fromSub($candidates, 'candidates')->orderByDesc('rating_avg')
                    ->orderByDesc('rank_score')->orderBy('user_id')->limit(24);
            }
            $score = $ranking->forBrief($embedding);
            $matches = $candidates->get()->map(function ($profile) use ($score) {
                $vector = json_decode($profile->search_embedding ?? '[]', true) ?: [];
                $similarity = $score(0.0, $vector);
                $profile->matchPercent = (int) round(max(0, min(100, $similarity)));
                $profile->score = (float) $profile->rank_score + $similarity;
                unset($profile->search_embedding);
                return $profile;
            });
            if (!$byRating) {
                $matches = $matches->sortByDesc('score')->take(24)->values();
            }
            $page = max(1, $request->integer('page', 1));
            $talent = new LengthAwarePaginator($matches->forPage($page, 12)->values(), $matches->count(), 12, $page, ['path' => $request->url()]);
            $talent->withQueryString();
            if ($page === 1 && $service && ($data['sort'] ?? 'rank') === 'rank') {
                $shortlist = $matches->take(3);
                $evidence = PortfolioItem::where('is_public', true)->where('service_id', $service->id)
                    ->whereIn('freelancer_id', $shortlist->pluck('user_id'))
                    ->selectRaw('freelancer_id, MIN(id) AS sample_id, COUNT(*) AS total')
                    ->groupBy('freelancer_id')->get()->keyBy('freelancer_id');
                $sample = PortfolioItem::whereIn('id', $evidence->pluck('sample_id'))->get(['id', 'title'])->keyBy('id');
                $offers = DB::table('freelancer_services')->where('service_id', $service->id)
                    ->whereIn('freelancer_id', $shortlist->pluck('user_id'))->pluck('price_from_cents', 'freelancer_id');
                $recommendations = $shortlist->filter(fn ($person) => $offers->has($person->user_id))
                    ->map(fn ($person) => ['person' => $person, 'service' => $service->name,
                        'count' => (int) ($evidence->get($person->user_id)?->total ?? 0),
                        'work' => $sample->get($evidence->get($person->user_id)?->sample_id)])
                    ->keyBy(fn ($match) => $match['person']->user_id);
            }
            if ($page === 1 && $request->user()?->role === 'client' && $request->user()->is_active) {
                Brief::create(['client_id' => $request->user()->id, 'description' => $data['description'],
                    'deadline_days' => $data['deadline_days'] ?? null, 'ai_extracted' => $brief, 'embedding' => $embedding,
                    'matches' => $matches->map(fn ($person, $index) => ['freelancer_id' => $person->user_id, 'score' => $person->score, 'position' => $index + 1])->all()]);
            }
        } else {
            $talent = $query->orderByDesc(($data['sort'] ?? 'rank') === 'rating' ? 'rating_avg' : 'rank_score')
                ->orderBy('user_id')->paginate(12)->withQueryString();
        }

        $this->attachPortraits($talent->getCollection());

        return view('marketplace.talent', ['talent' => $talent, 'brief' => $brief, 'recommendations' => $recommendations,
            'categories' => Service::where('is_active', true)->orderBy('category')->distinct()->pluck('category')]);
    }

    private function attachPortraits(\Illuminate\Support\Collection $talent): void
    {
        $accounts = User::whereIn('id', $talent->pluck('user_id'))->get(['id', 'email'])->keyBy('id');

        foreach ($talent as $person) {
            $person->avatar = $accounts->get($person->user_id)?->portraitUrl();
        }
    }

    public function bySlug(Request $request, string $slug)
    {
        $profile = DB::table('profile_links')->where('slug', $slug)->first(['user_id']);
        abort_unless($profile, 404);

        return $this->show($request, $profile->user_id);
    }

    public function show(Request $request, string $id)
    {
        $user = User::where('role', 'freelancer')->where('is_active', true)->findOrFail($id);
        $profile = FreelancerProfile::findOrFail($id);
        $options = $request->validate([
            'section' => 'nullable|in:overview,portfolio,services,reviews,about',
            'layout' => 'nullable|in:mosaic,grid,story,reel',
        ]);
        $section = $options['section'] ?? (isset($options['layout']) ? 'portfolio' : 'overview');
        $section = $section === 'portfolio' ? 'portfolio' : 'overview';
        $layout = $options['layout'] ?? $profile->portfolio_layout;
        $display = $layout === 'mosaic' ? 'mosaic' : 'grid';
        $work = PortfolioItem::where('freelancer_id', $id)->where('is_public', true)->orderBy('position')->orderBy('id');
        $isOwner = $request->user()?->is_active && $request->user()->id === $id;
        $badge = DB::table('v_find_talent')->where('user_id', $id)->value('has_badge');

        $workId = $request->validate(['work' => 'nullable|uuid'])['work'] ?? null;
        if ($isOwner && $section === 'portfolio') {
            $work = PortfolioItem::where('freelancer_id', $id)->orderBy('position')->orderBy('id');
        }
        $work->withCount('reactions')->withExists([
            'reactions as reacted' => fn ($query) => $query->where('user_id', $request->user()?->id),
        ]);
        if ($section === 'portfolio' && $workId) {
            $data = ['item' => (clone $work)->with(['blocks', 'service:id,name,category'])->findOrFail($workId)];
        } elseif ($section === 'portfolio') {
            $data = ['items' => $work->paginate(12)->withQueryString()];
        } else {
            $data = $this->profileOverview($profile, $work);
            $data['customCover'] = \Illuminate\Support\Facades\Storage::disk('local')->exists('account-covers/'.$id)
                ? route('account.portfolio-cover', $user) : null;
            if ($isOwner) {
                $data['serviceOffers'] = $data['services'];
                $data['availableServices'] = Service::where('is_active', true)->whereNotIn('id',
                    DB::table('freelancer_services')->where('freelancer_id', $id)->select('service_id'))
                    ->orderBy('name')->get();
            }
        }
        $avatar = $user->portraitUrl();

        $data += compact('user', 'profile', 'badge', 'display', 'section', 'avatar', 'isOwner');
        if ($request->header('X-Profile-Section') === '1') {
            return response()->view('marketplace.profile.content', $data)->header('Cache-Control', 'private, no-store')
                ->header('Vary', 'X-Profile-Section');
        }

        return response()->view('marketplace.profile', $data)
            ->header('Vary', 'X-Profile-Section')->header('Cache-Control', 'private, no-store');
    }

    public function reviews(Request $request, string $id)
    {
        User::where('role', 'freelancer')->where('is_active', true)->findOrFail($id);
        FreelancerProfile::findOrFail($id);
        $rating = $request->validate(['rating' => 'nullable|integer|between:1,5'])['rating'] ?? null;
        $reviews = $this->profileReviews($id)
            ->when($rating !== null, fn ($query) => $query->where('rating', $rating))
            ->simplePaginate(8)->appends($rating === null ? [] : ['rating' => $rating]);

        return response()->json([
            'html' => view('marketplace.profile.review-batch', compact('reviews'))->render(),
            'count' => $reviews->count(),
            'next' => $reviews->nextPageUrl(),
        ], headers: ['Cache-Control' => 'private, no-store']);
    }

    private function profileReviews(string $id): \Illuminate\Database\Eloquent\Builder
    {
        return Review::where('reviewee_id', $id)
            ->withCount(['reactions' => fn ($query) => $query
                ->whereNotNull('reviews.comment')->whereNull('reviews.comment_hidden_at')])
            ->withExists(['reactions as reacted' => fn ($query) => $query->where('user_id', auth()->id())])
            ->orderByDesc('reactions_count')->latest()->orderByDesc('id');
    }

    private function profileOverview(FreelancerProfile $profile, \Illuminate\Database\Eloquent\Builder $work): array
    {
        $projects = Project::where('freelancer_id', $profile->user_id)->where('status', 'completed')
            ->selectRaw('COUNT(*) AS total, COUNT(CASE WHEN delivered_at <= deadline_at THEN 1 END) AS on_time')->toBase()->first();
        $services = $this->profileServices($profile->user_id)->get([
            'services.id', 'services.name', 'services.category',
            'freelancer_services.price_from_cents', 'freelancer_services.display_order',
        ]);
        $criteria = Review::where('reviewee_id', $profile->user_id)
            ->selectRaw('COUNT(*) AS review_total, '.collect(array_keys(Review::CRITERIA))->map(fn ($column) => "AVG({$column}) AS {$column}")->implode(', '))
            ->first();

        return [
            'completed' => (int) $projects->total,
            'onTime' => (int) $projects->on_time,
            'cover' => PortfolioItem::where('freelancer_id',$profile->user_id)->where('is_public',true)
                ->where('media_kind','image')->orderBy('position')->orderBy('id')->first(['id','storage_path','media_url']),
            'reviewCriteria' => $criteria,
            'featuredWork' => (clone $work)->limit(3)->get(),
            'startingPrice' => $services->min('price_from_cents'),
            'services' => $services,
            'reviews' => $this->profileReviews($profile->user_id)
                ->paginate(8, pageName: 'reviews', total: (int) $criteria->review_total)->withQueryString()->fragment('profile-reviews-heading'),
        ];
    }

    private function profileServices(string $id): \Illuminate\Database\Eloquent\Builder
    {
        return Service::query()->join('freelancer_services', 'services.id', '=', 'freelancer_services.service_id')
            ->where('freelancer_services.freelancer_id', $id)->where('services.is_active', true)
            ->orderBy('freelancer_services.display_order')
            ->orderBy('services.name')->orderBy('services.id');
    }
}
