<header class="member-card panel">
    <div class="member-cover">
        @if($cover = $account->companyCoverUrl())<img @if($variants = \App\Support\ResponsiveImage::srcset($cover, [360,720,1440])) srcset="{{ $variants }}" sizes="100vw" @endif decoding="async" src="{{ $cover }}" alt="Company cover">@endif
        {{ $editor ?? '' }}
        @if(isset($editable) && $company)<a class="member-edit" href="{{ route('members.edit') }}" aria-label="Company branding">@include('layouts.partials.icon', ['icon' => 'camera'])</a>@endif
    </div>
    <div class="member-identity">
        <div class="member-portrait">@include('marketplace.partials.user-avatar', ['person' => $account])
            @if(isset($editable))<button type="button" class="member-edit" data-open-dialog="edit-avatar" aria-label="Edit profile photo">@include('layouts.partials.icon', ['icon' => 'edit'])</button>@endif
        </div>
        <div><p class="eyebrow">{{ $company?->company_name ?? ucfirst($account->role) }}</p><h1>{{ $account->full_name }}</h1></div>
    </div>
</header>
@include('marketplace.partials.freelancer-page-stats')
