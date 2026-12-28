<?php

namespace App\Http\Controllers;

use App\Models\{ClientProfile, Conversation, JobOpening, PortfolioItem, Project, Review, Subscription, User};
use App\Services\{ProfileImages, RoleIntegrity};
use App\Support\ProfileUrl;
use App\Support\RequestedPage;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB, Storage};
use Illuminate\Validation\{Rule, ValidationException};

class MemberController extends Controller
{
    private function member(User $account): void
    {
        abort_unless($account->is_active && $account->role === 'client' && RoleIntegrity::valid($account), 404);
    }

    private function namedAccount(string $slug): User
    {
        $account = User::where('member_slug', $slug)->firstOrFail();
        $this->member($account);
        abort_unless(auth()->user()?->is_active || ($account->member_details['public'] ?? false), 404);
        return $account;
    }

    public function named(string $slug)
    {
        return $this->show($this->namedAccount($slug));
    }

    public function image(string $slug, string $image)
    {
        $account = $this->namedAccount($slug);
        abort_unless($account->member_details['public'] ?? false, 404);
        $path = 'account-'.$image.'s/'.$account->id;
        $disk = Storage::disk('local');
        abort_unless($disk->exists($path) && ($image === 'avatar'
            ? $account->portraitUrl() === route('account.avatar',$account)
            : ClientProfile::whereKey($account->id)->exists()), 404);
        // Public visitors receive a bounded rendition without original image metadata.
        $source = @imagecreatefromstring($disk->get($path));
        abort_unless($source, 404);
        $limit = $image === 'avatar' ? 320 : 1600;
        $width = imagesx($source);
        $height = imagesy($source);
        $ratio = min(1, $limit / max($width,$height));
        $picture = imagescale($source, max(1,(int)($width*$ratio)), max(1,(int)($height*$ratio)));
        abort_unless($picture, 404);
        return response()->stream(fn()=>imagepng($picture, null, 4), 200, [
            'Content-Type'=>'image/png','Cache-Control'=>'private, no-store','X-Content-Type-Options'=>'nosniff',
        ]);
    }

    public function show(User $user)
    {
        $this->member($user);
        foreach (['reviews','work'] as $page) {
            RequestedPage::number(request(), $page);
        }
        if ($user->member_slug && request()->routeIs('account.member')) {
            return redirect()->route('members.named', [$user->member_slug]+request()->only('jobs','reviews','work'));
        }
        $account = $user;
        $viewer = auth()->user();
        $owner = $viewer?->id === $user->id;
        $company = ClientProfile::find($user->id);
        $details = $user->member_details ?? [];
        abort_if((request()->has('jobs') && (!$company || RequestedPage::number(request(), 'jobs') !== 1)) || (empty($details['show_work']) && request()->has('work')),404);
        $paid = $company && Subscription::paidPlan($user->id, 'company');
        if ($paid && !$owner && $viewer?->is_active && !request()->session()->has('member-seen.'.$user->id)) {
            User::whereKey($user->id)->increment('member_views');
            request()->session()->put('member-seen.'.$user->id, true);
        }
        $completed = Project::where('client_id', $user->id)->where('status','completed');
        $spent = $company && ($details['spending'] ?? false)
            ? (clone $completed)->join('invoices','invoices.proposal_id','=','projects.proposal_id')->sum('invoices.subtotal_cents') : null;
        $feedback = Review::join('users as writer','writer.id','=','reviews.reviewer_id')
            ->where('writer.role','freelancer')->where('writer.is_active',true)
            ->where('reviews.reviewee_id',$user->id)->whereNull('reviews.comment_hidden_at');
        $ratingColumns = ['COUNT(*) AS total', 'AVG(reviews.rating) AS average'];
        foreach (range(1, 5) as $star) {
            $ratingColumns[] = "SUM(reviews.rating = $star) AS stars_$star";
        }
        $ratings = (clone $feedback)->selectRaw(implode(', ', $ratingColumns))->first();
        if (request()->header('X-Member-List') === 'reviews' && request()->has('stars')) {
            $stars = request()->validate(['stars' => 'required|integer|between:1,5'])['stars'];
            $feedback->where('reviews.rating', $stars);
        }
        $reviews = $feedback->select('reviews.rating','reviews.comment','reviews.created_at','writer.id as author','writer.full_name')
            ->latest('reviews.created_at')->orderBy('reviews.id')->simplePaginate(5,['*'],'reviews')->withQueryString();
        $jobs = $company ? JobOpening::where('client_id',$user->id)->latest()->orderByDesc('id')
            ->limit(2)->get(['id','title','created_at']) : collect();
        $work = ($details['show_work'] ?? false) ? PortfolioItem::where('is_public',true)
            ->whereIn('project_id',(clone $completed)->select('id')->whereColumn('projects.freelancer_id','portfolio_items.freelancer_id'))
            ->whereIn('freelancer_id',User::where('is_active',true)->where('role','freelancer')->select('id'))
            ->join('users as artist','artist.id','=','portfolio_items.freelancer_id')
            ->orderByDesc('portfolio_items.id')->simplePaginate(6,['portfolio_items.id','portfolio_items.title',
                'portfolio_items.freelancer_id','portfolio_items.media_kind','portfolio_items.storage_path',
                'portfolio_items.media_url','portfolio_items.cover_url','artist.full_name as artist_name'],'work')->withQueryString() : collect();
        RequestedPage::check($reviews);
        if (!empty($details['show_work'])) RequestedPage::check($work);
        ProfileUrl::preload($reviews->pluck('author')->merge($work->pluck('freelancer_id')));
        $list = request()->header('X-Member-List');
        if (in_array($list, ['reviews', 'work'], true)) {
            abort_if($list === 'work' && empty($details['show_work']), 404);
            $items = $list === 'reviews' ? $reviews : $work;

            return response()->json([
                'html' => view('marketplace.partials.member-items', compact('items', 'list'))->render(),
                'next' => $items->hasMorePages() ? $items->currentPage() + 1 : null,
            ])->header('Cache-Control', 'private, no-store');
        }

        $paymentHours = Project::NONPAYMENT_HOURS;
        $stats = (clone $completed)->toBase()->selectRaw(
            'COUNT(*) AS total,
             COUNT(CASE WHEN final_paid_at >= delivered_at THEN 1 END) AS measured,
             COUNT(CASE WHEN final_paid_at BETWEEN delivered_at AND DATE_ADD(delivered_at, INTERVAL ? HOUR) THEN 1 END) AS timely',
            [$paymentHours]
        )->first();
        $count = $stats->total;
        $jobCount = $company ? JobOpening::where('client_id', $user->id)->count() : 0;
        $chat = $viewer?->role === 'freelancer' ? Conversation::where('client_id',$user->id)
            ->where('freelancer_id',$viewer->id)->orderByRaw('brief_id IS NULL DESC')->latest('last_message_at')->orderByDesc('id')->value('id') : null;
        return response()->view('marketplace.member', compact('account','company','details','owner','count','spent','reviews','ratings','jobs','work','chat','paid','jobCount','stats','paymentHours'))
            ->header('Cache-Control','private, no-store');
    }

    public function contact(Request $request, User $user)
    {
        $this->member($user);
        abort_unless(($user->member_details['contact'] ?? false) && $request->user()->freelancerProfile, 404);
        $chat = Conversation::forPair($user->id, $request->user()->id);
        return redirect()->route('conversations.show',$chat);
    }

    public function edit(Request $request)
    {
        $account = $request->user();
        $company = ClientProfile::find($account->id);
        $details = $account->member_details ?? [];
        $paid = $company && Subscription::paidPlan($account->id,'company');
        return view('marketplace.member-settings',compact('company','account','details','paid'));
    }

    public function update(Request $request, ProfileImages $images)
    {
        $account = $request->user();
        $company = ClientProfile::find($account->id);
        $paid = $company && Subscription::paidPlan($account->id,'company');
        $request->merge(['member_slug'=>is_string($request->member_slug) ? strtolower($request->member_slug) : $request->member_slug]);
        $data = $request->validate([
            'member_slug'=>['nullable','required_if:public,1','string','min:3','max:64','regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/D',Rule::unique('users')->ignore($account)],
            'about'=>'nullable|string|max:1200','city'=>'nullable|string|max:80',
            'public'=>'sometimes|boolean','contact'=>'sometimes|boolean','show_work'=>'sometimes|boolean',
            ...ProfileImages::RULES,...ProfileImages::REMOVAL_RULES,
            'cover'=>$paid ? ProfileImages::RULES['cover'] : 'prohibited',
            ...($company ? [
                'address'=>'nullable|string|max:180','instagram'=>'nullable|url:https|max:255|regex:~^https://(www\.)?instagram\.com/~i',
                'company_name'=>'required|string|max:150','industry'=>'nullable|string|max:100',
                'website'=>'nullable|url:https|max:255','linkedin'=>'nullable|url:https|max:255|regex:~^https://(www\.)?linkedin\.com/(company|in)/~i',
                'founded'=>'nullable|integer|min:1000|max:'.date('Y'),
                'size'=>'nullable|in:1,2–10,11–50,51–200,201–500,501+',
                'spending'=>'sometimes|boolean',
            ] : ['full_name'=>'required|string|max:150']),
            'brand'=>$paid ? 'nullable|in:classic,dusk,forest' : 'prohibited',
        ]);
        $details = array_intersect_key($data,array_flip(['about','city','address','instagram','linkedin','founded','size']));
        if ($company && !empty($account->member_details['demo_social'])) $details['demo_social'] = true;
        foreach (['public','contact','show_work','spending'] as $key) {
            $details[$key] = (bool) ($data[$key] ?? false);
        }
        $details['brand'] = $data['brand'] ?? $account->member_details['brand'] ?? 'classic';
        try {
            DB::transaction(function () use ($account,$company,$details,$data,$images) {
                $account->forceFill(['member_slug'=>$data['member_slug'] ?? null,'member_details'=>$details,
                    'full_name'=>$data['full_name'] ?? $account->full_name])->save();
                if ($company) {
                    $company->update(['company_name'=>$data['company_name'],'industry'=>$data['industry'] ?? null,'website'=>$data['website'] ?? null]);
                }
                $images->save($account,$data);
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['member_slug'=>'This profile link is already taken.']);
        }
        return redirect()->route('account.member',$account)->with('status','Profile updated.');
    }
}
