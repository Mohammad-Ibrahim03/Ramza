<a @class(['nav-link-item', 'is-active' => request()->routeIs(...$activeOn)]) href="{{ route($destination) }}" @if(request()->routeIs(...$activeOn)) aria-current="page" @endif>
    @if($workspace && $icon)<span aria-hidden="true">{!! $icon !!}</span>@endif {{ $label }}
</a>
