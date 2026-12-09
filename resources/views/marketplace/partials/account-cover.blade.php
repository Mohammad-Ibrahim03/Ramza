<header class="member-card panel">
    <div class="member-cover">
        @if($cover = $account->companyCoverUrl())<img src="{{ $cover }}" alt="Company cover">@endif
        {{ $editor ?? '' }}
        @if(isset($editable) && $company)<button type="button" class="member-edit" data-open-dialog="edit-cover" aria-label="Edit company cover">@include('layouts.partials.icon', ['icon' => 'camera'])</button>@endif
    </div>
    <div class="member-identity">
        <div class="member-portrait">@include('marketplace.partials.user-avatar', ['person' => $account])
            @if(isset($editable))<button type="button" class="member-edit" data-open-dialog="edit-avatar" aria-label="Edit profile photo">@include('layouts.partials.icon', ['icon' => 'edit'])</button>@endif
        </div>
        <div><p class="eyebrow">{{ $company?->company_name ?? ucfirst($account->role) }}</p><h1>{{ $account->full_name }}</h1></div>
    </div>
</header>
@include('marketplace.partials.freelancer-page-stats')
