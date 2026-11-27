<div id="profile-content" class="profile-content" data-profile-current="{{ $section }}">
    @if($section === 'portfolio' && request()->header('X-Profile-Section') !== '1')
        <a class="text-link page-back" href="{{ isset($item) ? route('talent.show', [$user->id, 'section' => 'portfolio', 'layout' => $display, 'page' => max(1, request()->integer('page', 1))]) : route('talent.show', $user->id) }}">&larr; {{ isset($item) ? 'Back to portfolio' : 'Back to profile' }}</a>
    @endif
    @include('marketplace.profile.'.(isset($item) ? 'work' : $section))
</div>
