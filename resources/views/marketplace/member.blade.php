@extends('layouts.app')
@section('title', $company?->company_name ?? $account->full_name)
@push('styles')
<link rel="stylesheet" href="{{ asset('css/member.css') }}">
@endpush
@section('content')
@php
    $name = $company?->company_name ?? $account->full_name;
    $portrait = $account->portraitUrl();
    $cover = $company ? $account->companyCoverUrl() : null;
    if (!auth()->check()) {
        if ($portrait && Storage::disk('local')->exists('account-avatars/'.$account->id)) $portrait = route('members.image',[$account->member_slug,'avatar']);
        if ($cover) $cover = route('members.image',[$account->member_slug,'cover']);
    }
@endphp
<div class="buyer-page">
<header class="panel member-card">
    <div class="member-cover" data-brand="{{ $paid ? ($details['brand'] ?? 'classic') : 'classic' }}">
        @if($cover)<img src="{{ $cover }}" alt="">@endif
    </div>
    <div class="member-identity">
        <div class="member-portrait"><span class="person-avatar" style="{{ \App\Support\DisplayPreferences::gradient($account) }}">
            @if($portrait)<img src="{{ $portrait }}" alt="">@else{{ str($name)->explode(' ')->filter()->take(2)->map(fn($word)=>mb_substr($word,0,1))->implode('') }}@endif
        </span></div>
        <div class="buyer-name"><p class="eyebrow">{{ $company ? 'Company' : 'Individual client' }}</p>
            <h1>{{ $name }}</h1>
            <div class="buyer-meta">
                @if($account->member_slug)<span>{{ '@'.$account->member_slug }}</span>@endif
                @if($account->email_verified_at)<span>✓ Email verified</span>@endif
                @if($details['city'] ?? null)<span>{{ $details['city'] }}</span>@endif
                <span>Joined {{ $account->created_at->format('M Y') }}</span>
            </div>
        </div>
        @if($owner)
            <a id="edit-profile-company" class="btn btn-primary" href="{{ route('members.edit') }}">Edit profile</a>
        @elseif($chat)
            <a class="btn btn-primary" href="{{ route('conversations.show',$chat) }}">Open messages</a>
        @elseif(auth()->user()?->role==='freelancer' && ($details['contact'] ?? false) && auth()->user()->freelancerProfile)
            <form method="post" action="{{ route('members.contact',$account) }}">@csrf<button class="btn btn-primary">Send message</button></form>
        @endif
    </div>
</header>
@if($owner)<div class="buyer-meta"><span>{{ ($details['public'] ?? false) ? 'Visible on the web' : 'Visible to signed-in members' }}</span>
@if($account->member_slug)<a class="text-link" href="{{ route('members.named',$account->member_slug) }}">{{ route('members.named',$account->member_slug) }}</a>@endif</div>@endif
<div class="buyer-stats">
    <div class="panel">Completed projects<strong>{{ $count }}</strong></div>
    <div class="panel">Freelancer rating<strong>{{ $ratings->total ? number_format($ratings->average,2).' / 5' : 'New' }}</strong></div>
    <div class="panel">Reviews<strong>{{ $ratings->total }}</strong></div>
    @if($spent !== null)<div class="panel">Completed project value<strong>USD {{ number_format($spent/100,2) }}</strong></div>@endif
    @if($paid && $owner)<div class="panel">Member visits · private<strong>{{ $account->member_views }}</strong></div>@endif
</div>
<div class="buyer-layout">
    <div class="buyer-column">
        @if($details['about'] ?? null)<section class="panel"><h2>About {{ $name }}</h2><p class="message">{{ $details['about'] }}</p></section>@endif
        @if($details['show_work'] ?? false)
        <section class="panel" id="work"><h2>Selected collaborations</h2>
            <div class="commission-grid">
            @forelse($work as $item)
                <a class="commission text-link" href="{{ \App\Support\ProfileUrl::to([$item->freelancer_id,'section'=>'portfolio','work'=>$item->id]) }}">
                    @php($image = $item->media_kind === 'image' ? ($item->storage_path ? route('portfolio.media', $item) : $item->media_url) : $item->cover_url)
                    @if($image)<img loading="lazy" src="{{ $item->coverPreview($image) }}" alt="">@endif
                    <strong>{{ $item->title }} ↗</strong><small>{{ $item->artist_name }}</small>
                </a>
            @empty<p>No published collaborations yet.</p>@endforelse
            </div>
            {{ $work->fragment('work')->links() }}
        </section>
        @endif
        <section class="panel" id="reviews"><h2>Feedback from freelancers</h2>
            @forelse($reviews as $review)
                <article class="buyer-row">
                    <div class="buyer-pair"><a class="text-link" href="{{ \App\Support\ProfileUrl::to($review->author) }}">{{ $review->full_name }}</a><strong>★ {{ $review->rating }} / 5</strong></div>
                    @if($review->comment)<p class="message">{{ $review->comment }}</p>@endif
                    <small>{{ $review->created_at->format('M Y') }}</small>
                </article>
            @empty<p class="text-muted">No reviews to display yet.</p>@endforelse
            {{ $reviews->fragment('reviews')->links() }}
        </section>
    </div>
    <aside class="buyer-column">
        <section class="panel"><h2>{{ $company ? 'Company details' : 'Client details' }}</h2>
            @foreach(['Industry'=>$company?->industry,'Founded'=>$details['founded'] ?? null,'Team size'=>$details['size'] ?? null,'Member since'=>$account->created_at->format('F Y')] as $key=>$value)
                @if($value)<div class="buyer-pair buyer-row"><span>{{ $key }}</span><strong>{{ $value }}</strong></div>@endif
            @endforeach
            @if($company && !empty($details['address']))
                <a class="buyer-row text-link" target="_blank" rel="noopener noreferrer" href="https://www.google.com/maps/search/?api=1&amp;query={{ rawurlencode($details['address']) }}">{{ $details['address'] }} ↗</a>
            @endif
            @php($sample = $company && !empty($details['demo_social']) ? 'https://www.google.com/' : null)
            @foreach(['Website'=>$company?->website,'LinkedIn'=>$details['linkedin'] ?? $sample,'Instagram'=>$details['instagram'] ?? $sample] as $label=>$link)
                @if($link && filter_var($link,FILTER_VALIDATE_URL) && parse_url($link,PHP_URL_SCHEME)==='https')
                    <a class="buyer-row text-link" href="{{ $link }}" rel="noopener noreferrer nofollow ugc" target="_blank">{{ $label }} ↗</a>
                @endif
            @endforeach
        </section>
        @if($company)
        <section class="panel" id="jobs"><h2>Open jobs</h2>
            @forelse($jobs as $job)
                @if(auth()->user()?->role === 'freelancer' || ($owner && $paid))
                    <a class="buyer-row text-link" href="{{ route('jobs.show',$job) }}">{{ $job->title }} ↗<small>Posted {{ $job->created_at->format('M j, Y') }}</small></a>
                @else
                    <div class="buyer-row">{{ $job->title }}<small>Posted {{ $job->created_at->format('M j, Y') }}</small></div>
                @endif
            @empty<p class="text-muted">No open jobs right now.</p>@endforelse
            {{ $jobs->fragment('jobs')->links() }}
        </section>
        @endif
    </aside>
</div>
</div>
@endsection
