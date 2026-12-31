@extends('layouts.app')
@section('title', $company?->company_name ?? $account->full_name)
@push('styles')
<link rel="stylesheet" href="{{ \App\Support\PageAsset::url('css/member.css', '?v=gallery7') }}">
<script defer src="{{ \App\Support\PageAsset::url('js/member-gallery.js', '?v=7') }}"></script>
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
        @if($cover)<img @if($variants = \App\Support\ResponsiveImage::srcset($cover, [360,720,1440])) srcset="{{ $variants }}" sizes="100vw" @endif decoding="async" src="{{ $cover }}" alt="">@endif
    </div>
    <div class="member-identity">
        <div class="member-portrait"><span class="person-avatar" style="{{ \App\Support\DisplayPreferences::gradient($account) }}">
            @if($portrait)<img @if($variants = \App\Support\ResponsiveImage::srcset($portrait, [192,360])) srcset="{{ $variants }}" sizes="150px" @endif decoding="async" src="{{ $portrait }}" alt="">@else{{ str($name)->explode(' ')->filter()->take(2)->map(fn($word)=>mb_substr($word,0,1))->implode('') }}@endif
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
    <div class="buyer-stats">
        <div class="panel stat-completed">
            @include('layouts.partials.icon', ['icon'=>'project-done'])
            <div>Completed projects<strong>{{ $count }}</strong>Since {{ $account->created_at->format('M Y') }}</div>
        </div>
        <div class="panel stat-rating">
            @include('layouts.partials.icon', ['icon'=>'rating-star'])
            <div>Average rating<strong>{{ $ratings->total ? number_format($ratings->average,2) : 'New' }}</strong>
                {{ $ratings->total }} {{ Str::plural('review', $ratings->total) }}
            </div>
        </div>
        @if($company)
            <div class="panel stat-jobs">
                @include('layouts.partials.icon', ['icon'=>'open-position'])
                <div>Open jobs<strong>{{ $jobCount }}</strong>{{ $jobCount ? 'Hiring now' : 'No openings' }}</div>
            </div>
        @endif
        <div class="panel stat-payment">
            @include('layouts.partials.icon', ['icon'=>'payment-time'])
            <div>Paid within {{ $paymentHours }}h
                <strong>{{ $stats->measured ? round(100 * $stats->timely / $stats->measured).'%' : '—' }}</strong>
                {{ $stats->measured ? $stats->timely.' of '.$stats->measured.' final payments' : 'No payment history yet' }}
            </div>
        </div>
    </div>
    @if($owner || $spent !== null)
        <div class="buyer-meta member-private">
            @if($spent !== null)<span>Completed project value · USD {{ number_format($spent/100,2) }}</span>@endif
            @if($owner)
                <span>{{ ($details['public'] ?? false) ? 'Visible on the web' : 'Visible to signed-in members' }}</span>
                @if($account->member_slug)<a class="text-link" href="{{ route('members.named',$account->member_slug) }}">{{ route('members.named',$account->member_slug) }}</a>@endif
                @if($paid)<strong>Only you can see · {{ $account->member_views }} profile visits</strong>@endif
            @endif
        </div>
    @endif
</header>
<div class="buyer-layout">
    <div class="buyer-column">
        @if($details['about'] ?? null)<section class="panel"><h2>About {{ $name }}</h2><p class="message">{{ $details['about'] }}</p></section>@endif
        @if($details['show_work'] ?? false)
            @include('marketplace.partials.member-gallery', ['list'=>'work','items'=>$work])
        @endif
    </div>
    <aside class="buyer-column">
        @if($company)
        @php($canBrowseJobs = auth()->user()?->canBrowseJobs())
        <section class="panel" id="jobs">
            <div class="buyer-pair">
                <h2>Open jobs</h2>
                @if($canBrowseJobs && $jobs->count())
                    <a class="text-link" href="{{ route('jobs.index', ['company'=>$account->id]) }}">View all jobs ↗</a>
                @endif
            </div>
            @forelse($jobs as $job)
                @if($canBrowseJobs)
                    <a class="buyer-row text-link" href="{{ route('jobs.show',$job) }}">{{ $job->title }} ↗<small>Posted {{ $job->created_at->format('M j, Y') }}</small></a>
                @else
                    <div class="buyer-row">{{ $job->title }}<small>Posted {{ $job->created_at->format('M j, Y') }}</small></div>
                @endif
            @empty<p class="text-muted">No open jobs right now.</p>@endforelse
        </section>
        @endif
        <section class="panel member-details">
            <h2>{{ $company ? 'Company details' : 'Client details' }}</h2>
            <dl>
                @foreach(['Industry'=>$company?->industry,'Founded'=>$details['founded'] ?? null,'Team size'=>$details['size'] ?? null,'Member since'=>$account->created_at->format('F Y')] as $key=>$value)
                    @if(filled($value))<div><dt>{{ $key }}</dt><dd>{{ $value }}</dd></div>@endif
                @endforeach
            </dl>
            @if($company && !empty($details['address']))
                <a class="buyer-row text-link" target="_blank" rel="noopener noreferrer" href="https://www.google.com/maps/search/?api=1&amp;query={{ rawurlencode($details['address']) }}"><span>{{ $details['address'] }}</span><span aria-hidden="true">↗</span></a>
            @endif
            @php($sample = $company && !empty($details['demo_social']) ? 'https://www.google.com/' : null)
            @foreach(['Website'=>$company?->website,'LinkedIn'=>$details['linkedin'] ?? $sample,'Instagram'=>$details['instagram'] ?? $sample] as $label=>$link)
                @if($link && filter_var($link,FILTER_VALIDATE_URL) && parse_url($link,PHP_URL_SCHEME)==='https')
                    <a class="buyer-row text-link" href="{{ $link }}" rel="noopener noreferrer nofollow ugc" target="_blank"><span>{{ $label }}</span><span aria-hidden="true">↗</span></a>
                @endif
            @endforeach
        </section>
    </aside>
</div>
@include('marketplace.partials.member-gallery', ['list'=>'reviews','items'=>$reviews])
</div>
@endsection
