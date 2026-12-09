<div class="theme-control">
    @if($inMenu ?? false)<span>Appearance</span>@endif
    <button type="button" class="theme-switch" data-theme-switch role="switch" aria-label="Light mode" aria-checked="false" title="Switch light or dark mode">
        <span>@include('layouts.partials.icon', ['icon' => 'moon'])</span>
        <span>@include('layouts.partials.icon', ['icon' => 'sun'])</span>
    </button>
</div>
