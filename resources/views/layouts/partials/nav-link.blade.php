@php($navActive = request()->routeIs(...$activeOn))
<a @if($destination === 'talent.index' && !request()->routeIs('talent.index')) data-directory-style="{{ \App\Support\PageAsset::url('css/talent-directory.css', '?v=original-colours') }}" @endif @class(['nav-link-item', 'is-active' => $navActive]) href="{{ route($destination) }}" @if($navActive) aria-current="page" @endif>
    @if($workspace && $icon)<span aria-hidden="true">{!! $icon !!}</span>@endif {{ $label }}
</a>
