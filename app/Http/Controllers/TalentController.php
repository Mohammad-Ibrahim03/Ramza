<?php

namespace App\Http\Controllers;

use App\Models\LandingAd;
use App\Models\FreelancerProfile;
use App\Models\Plan;
use App\Models\PortfolioItem;
use App\Models\Project;
use App\Models\Review;
use App\Models\Service;
use App\Models\User;
use App\Services\TalentDirectory;
use App\Support\RequestedPage;
use App\Services\LandingHighlights;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Http\Request;

class TalentController extends Controller
{
    private const WORKS_PER_PAGE = 12;
    private const REVIEWS_PER_PAGE = 8;

    public function home(LandingHighlights $highlights)
    {
        $rankedGroups = null;
        $demo = ['description' => 'Logo design for a coffee shop', 'deadline_days' => 14];
        $quotes = collect();
        $services = Service::where('is_active', true);
        if (!request()->routeIs('preview.ramza')) {
            $rankedGroups = $this->rankedShowcase();
            // Anonymous local demo avoids client brief history and external AI calls.
            $directory = app()->makeWith(TalentDirectory::class, ['ai' => app(\App\Services\Ai\LocalAiProvider::class)]);
            $talent = $directory->search($demo, 1, route('talent.index'), null)['talent']->getCollection()->take(3);
            $this->attachPortraits($talent);
            $quotes = Review::join('v_find_talent as t', 't.user_id', '=', 'reviews.reviewee_id')
                ->join('users as author', 'author.id', '=', 'reviews.reviewer_id')
                ->leftJoin('client_profiles as client', 'client.user_id', '=', 'author.id')
                ->where('author.role', 'client')->where('author.is_active', true)
                ->where('reviews.rating', 5)->whereNull('reviews.comment_hidden_at')
                ->whereRaw('CHAR_LENGTH(TRIM(reviews.comment)) BETWEEN 12 AND 240')
                ->latest('reviews.created_at')->orderBy('reviews.id')->limit(60)
                ->select('reviews.comment', 'reviews.reviewer_id','author.member_slug')
                ->selectRaw("JSON_UNQUOTE(JSON_EXTRACT(author.member_details, '$.public')) = 'true' AS member_public")
                ->selectRaw("COALESCE(NULLIF(TRIM(client.company_name), ''), author.full_name) AS reviewer")
                ->get()->unique('comment')->take(15);
            $reviewers = $quotes->keyBy('reviewer_id');
            $authors = User::whereIn('id', $reviewers->keys())->get(['id', 'email', 'role'])
                ->mapWithKeys(function (User $author) use ($reviewers) {
                    $picture = $author->portraitUrl();
                    if ($picture && !request()->user()?->is_active && $picture !== User::demoPortraitFor($author->email)) {
                        $review = $reviewers->get($author->id);
                        $picture = $review->member_public && $review->member_slug
                            ? route('members.image', [$review->member_slug, 'avatar']) : User::demoPortraitFor($author->email);
                    }
                    return [$author->id => $picture];
                });
            foreach ($quotes as $quote) {
                $quote->picture = $authors->get($quote->reviewer_id);
            }
            if (request()->has('company')) {
                $id = request()->query('company');
                abort_unless(is_string($id), 404);
                $published = $quotes->whereStrict('reviewer_id', $id);
                abort_if($published->isEmpty(), 404);
                return view('marketplace.company-preview', ['company' => $published->first(), 'published' => $published]);
            }
        } else {
            $talent = DB::table('v_find_talent')->orderByDesc('rank_score')->limit(3)->get([
                'user_id', 'full_name', 'headline', 'city', 'rank', 'rating_avg', 'boost', 'has_badge',
            ]);
            $this->attachPortraits($talent);

        }

        return view('marketplace.landing', [
            'demo' => $demo,
            'quotes' => $quotes,
            'services' => $services->get(['id','category','name','min_price_cents']),
            'talent' => $talent,
            'rankedGroups' => $rankedGroups,
            'plans' => Plan::available()->orderBy('price_cents')->get(),
            'reels' => $highlights->reels(),
            'stars' => $highlights->starWork(),
            'popularWork' => $quotes->isEmpty() ? $highlights->popularWork() : collect(),
            'ads' => LandingAd::live()->orderBy('sort_order')->orderBy('id')->get(['id', 'title', 'sponsor_name', 'category', 'image_path']),
        ]);
    }

    private function rankedShowcase(): \Illuminate\Support\Collection
    {
        $base = DB::table('v_find_talent as t')
            ->join('freelancer_profiles as fp', 'fp.user_id', '=', 't.user_id')
            ->select(['t.user_id', 't.full_name', 't.headline', 't.city', 't.rank', 't.rating_avg',
                't.boost', 't.has_badge', 'fp.rating_count', 'fp.points'])
            ->selectRaw("FIELD(fp.rank, 'bronze', 'silver', 'gold', 'platinum') as tier")
            ->orderByDesc('tier')->orderByDesc('fp.points')
            ->orderByDesc('fp.rating_avg')->orderByDesc('fp.rating_count')->orderBy('fp.user_id')
            ->limit(3);

        // Each branch returns at most three rows, independent of subscription boosts.
        $query = null;
        foreach (['written' => ['writing'], 'audio' => ['audio'],
            'visual' => ['design', 'architecture', 'video', 'art', 'photography', 'digital']] as $medium => $categories) {
            $offers = DB::table('freelancer_services as f')->join('services as s', 's.id', '=', 'f.service_id')
                ->selectRaw('1')->whereColumn('f.freelancer_id', 't.user_id')
                ->where('s.is_active', true)->whereIn('s.category', $categories);
            $works = DB::table('portfolio_items as i')->join('services as s', 's.id', '=', 'i.service_id')
                ->selectRaw('1')->whereColumn('i.freelancer_id', 't.user_id')
                ->whereNull('i.deleted_at')->where('i.is_public', true)->whereIn('s.category', $categories);
            $branch = (clone $base)->selectRaw('? as medium', [$medium])
                ->where(fn ($q) => $q->whereExists($offers)->orWhereExists($works));
            $query = $query ? $query->unionAll($branch) : $branch;
        }

        $rows = $query->orderByDesc('tier')->orderByDesc('points')
            ->orderByDesc('rating_avg')->orderByDesc('rating_count')->orderBy('user_id')->get();
        $this->attachPortraits($rows);
        $ids = $rows->pluck('user_id')->unique()->values();
        $work = DB::table('portfolio_items')->select('freelancer_id', 'service_id')
            ->whereIn('freelancer_id', $ids)->where('is_public', true);
        $byPerson = DB::table('freelancer_services')->select('freelancer_id', 'service_id')
            ->whereIn('freelancer_id', $ids)->union($work)->get()->groupBy('freelancer_id');
        foreach ($rows as $person) {
            $person->serviceIds = $byPerson->get($person->user_id, collect())->pluck('service_id')->filter();
        }

        return $rows->groupBy('medium');
    }

    public function index(Request $request, TalentDirectory $directory)
    {
        $page = RequestedPage::number($request);
        $filters = Validator::make($request->query(), ['name' => 'nullable|string|max:120', 'description' => 'nullable|string|max:3000', 'deadline_days' => 'nullable|integer|min:1|max:365', 'category' => 'nullable|string|max:80', 'city' => 'nullable|string|max:80', 'verified' => 'nullable|boolean', 'sort' => 'nullable|in:rank,rating']);
        if ($filters->fails() && !$request->expectsJson()) {
            return redirect()->route('talent.index')->withErrors($filters);
        }
        $data = $filters->validate();
        $results = $directory->search($data, $page, $request->url(), $request->user());
        $this->attachPortraits($results['talent']->getCollection());

        return view('marketplace.talent', $results + [
            'categories' => \App\Services\DirectoryLabels::categories(),
        ]);
    }

    private function attachPortraits(\Illuminate\Support\Collection $talent): void
    {
        if ($talent->isEmpty()) {
            return;
        }

        $accounts = User::join('freelancer_profiles as fp', 'fp.user_id', '=', 'users.id')
            ->whereIn('users.id', $talent->pluck('user_id'))->get(['users.id', 'users.email', 'users.role', 'fp.profile_slug'])->keyBy('id');
        \App\Support\ProfileUrl::remember($accounts->pluck('profile_slug', 'id')->all());

        foreach ($talent as $person) {
            $account = $accounts->get($person->user_id);
            $person->avatar = $account?->portraitUrl();
            if ($account && ! $person->avatar) {
                $person->gradient = \App\Support\DisplayPreferences::gradient($account);
            }
        }
    }

    public function bySlug(Request $request, string $slug)
    {
        $user = User::join('profile_links as links', 'links.user_id', '=', 'users.id')
            ->where('links.slug', $slug)->where('users.role', 'freelancer')->where('users.is_active', true)
            ->firstOrFail(['users.*']);
        return $this->renderProfile($request, $user);
    }

    public function show(Request $request, string $id)
    {
        $user = User::where('role', 'freelancer')->where('is_active', true)->findOrFail($id);
        return $this->renderProfile($request, $user);
    }

    private function renderProfile(Request $request, User $user)
    {
        $id = $user->id;
        $options = Validator::make($request->query(), [
            'section' => 'nullable|in:overview,portfolio,services,reviews,about',
            'layout' => 'nullable|in:mosaic,grid',
            'work' => 'sometimes|required|uuid',
        ]);
        abort_if($options->fails(), 404);
        $options = $options->validated();
        $page = RequestedPage::number($request);
        $reviewPage = RequestedPage::number($request, 'reviews');
        $default = \App\Support\DisplayPreferences::read($user)['start'] ?? 'overview';
        $section = $options['section'] ?? (isset($options['layout']) ? 'portfolio' : ($request->hasAny(['reviews', 'work', 'page']) ? 'overview' : $default));
        $section = $section === 'portfolio' ? 'portfolio' : 'overview';
        $profile = FreelancerProfile::select('user_id', 'profile_slug', 'portfolio_layout', 'headline')
            ->when($section === 'overview', fn ($q) => $q->addSelect(['kind','bio','city','university','skills',
                'cv_url','is_verified','verified_at','points','rank','rating_avg','rating_count','public_cv'])
                ->selectSub(DB::table('v_find_talent')->where('user_id', $id)->select('has_badge'), 'badge'))
            ->findOrFail($id);
        \App\Support\ProfileUrl::remember([$id => $profile->profile_slug]);
        $layout = $options['layout'] ?? $profile->portfolio_layout;
        $display = $layout === 'mosaic' ? 'mosaic' : 'grid';
        $work = PortfolioItem::where('freelancer_id', $id)->where('is_public', true);
        $isOwner = $request->user()?->is_active && $request->user()->id === $id;
        $badge = $profile->getAttributes()['badge'] ?? false;

        $workId = $options['work'] ?? null;
        abort_if($section !== 'portfolio' && ($workId || $page > 1), 404);
        abort_if($section === 'portfolio' && $reviewPage > 1, 404);
        if ($isOwner && $section === 'portfolio') {
            $work = PortfolioItem::where('freelancer_id', $id);
        }
        if ($section === 'portfolio') {
            $work->forDisplay($display);
        }
        $work->withCount('reactions')->withExists([
            'reactions as reacted' => fn ($query) => $query->where('user_id', $request->user()?->id),
        ]);
        if ($section === 'portfolio' && $workId) {
            $data = ['item' => (clone $work)->with(['blocks', 'service:id,name,category'])->findOrFail($workId)];
            // Only deep return links carry a page beyond the first.
            abort_if($page > 1 && !(clone $work)->offset(($page - 1) * self::WORKS_PER_PAGE)->limit(1)->exists(), 404);
        } elseif ($section === 'portfolio') {
            $data = ['items' => $work->paginate(self::WORKS_PER_PAGE)->withQueryString()];
            abort_if($page > $data['items']->lastPage(), 404);
        } else {
            $hasCover = \Illuminate\Support\Facades\Storage::disk('local')->exists('account-covers/'.$id);
            $data = $this->profileOverview($profile, $work, $hasCover);
            abort_if($reviewPage > $data['reviews']->lastPage(), 404);
            $data['customCover'] = $hasCover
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
                ->header('X-Robots-Tag', 'noindex')
                ->header('Vary', 'X-Profile-Section');
        }

        return response()->view('marketplace.profile', $data)
            ->header('Vary', 'X-Profile-Section')->header('Cache-Control', 'private, no-store');
    }

    public function reviews(Request $request, string $id)
    {
        $page = RequestedPage::number($request);
        User::where('role', 'freelancer')->where('is_active', true)->findOrFail($id);
        FreelancerProfile::findOrFail($id);
        $rating = $request->validate(['rating' => 'nullable|integer|between:1,5'])['rating'] ?? null;
        $reviews = $this->profileReviews($id)
            ->when($rating !== null, fn ($query) => $query->where('rating', $rating))
            ->simplePaginate(self::REVIEWS_PER_PAGE)->appends($rating === null ? [] : ['rating' => $rating]);
        abort_if($page > 1 && $reviews->isEmpty(), 404);

        return response()->json([
            'html' => view('marketplace.profile.review-batch', compact('reviews'))->render(),
            'count' => $reviews->count(),
            'next' => $reviews->nextPageUrl(),
        ], headers: ['Cache-Control' => 'private, no-store']);
    }

    private function profileReviews(string $id): \Illuminate\Database\Eloquent\Builder
    {
        return Review::where('reviewee_id', $id)
            ->with(['clientAuthor:id,role,member_slug,full_name,member_details', 'clientAuthor.clientProfile:user_id,company_name'])
            ->withCount(['reactions' => fn ($query) => $query
                ->whereNotNull('reviews.comment')->whereNull('reviews.comment_hidden_at')])
            ->withExists(['reactions as reacted' => fn ($query) => $query->where('user_id', auth()->id())])
            ->orderByDesc('reactions_count')->latest()->orderByDesc('id');
    }

    private function profileOverview(FreelancerProfile $profile, \Illuminate\Database\Eloquent\Builder $work, bool $hasCover): array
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
            'cover' => $hasCover ? null : PortfolioItem::where('freelancer_id',$profile->user_id)->where('is_public',true)
                ->where('media_kind','image')->orderBy('position')->orderBy('id')->first(['id','storage_path','media_url']),
            'reviewCriteria' => $criteria,
            'featuredWork' => (clone $work)->forDisplay('selected')->limit(3)->get(),
            'startingPrice' => $services->min('price_from_cents'),
            'services' => $services,
            'reviews' => $this->profileReviews($profile->user_id)
                ->paginate(self::REVIEWS_PER_PAGE, pageName: 'reviews', total: (int) $criteria->review_total)->withQueryString()->fragment('profile-reviews-heading'),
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
