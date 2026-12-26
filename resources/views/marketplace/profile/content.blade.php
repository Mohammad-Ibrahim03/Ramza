<div id="profile-content" class="profile-content" data-profile-current="{{ $section }}">
    @if(!isset($item) && $section === 'portfolio' && request()->header('X-Profile-Section') !== '1')
        <a class="text-link page-back" href="{{ \App\Support\ProfileUrl::to([$user->id, 'section'=>'overview']) }}">&larr; Back to profile</a>
    @endif
    @include('marketplace.profile.'.(isset($item) ? 'work' : $section))
</div>
