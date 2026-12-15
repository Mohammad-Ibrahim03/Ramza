@php
    $canReact = auth()->user()?->is_active && in_array(auth()->user()->role, ['client', 'freelancer'], true);
    $tag = $canReact ? 'button' : (auth()->guest() ? 'a' : 'span');
    $isWork = $icon === 'heart';
@endphp
<div @class(['reaction-control', 'reaction-control--work' => $isWork && !($alignLeft ?? false)])>
    <{{ $tag }} class="{{ $tag === 'span' ? 'reaction-total' : 'btn btn-outline-primary btn-sm reaction-button' }}"
        @if($canReact)
            type="button" data-reaction="{{ parse_url($action, PHP_URL_PATH) }}" aria-label="{{ $isWork ? 'Like project' : 'Like review' }}" data-token="{{ csrf_token() }}"
            aria-pressed="{{ $record->reacted ? 'true' : 'false' }}"
        @elseif(auth()->guest())
            href="{{ route('login') }}"
        @endif
    >
        <svg class="reaction-icon" width="16" height="16" viewBox="0 0 24 24" fill="none"
            stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"
            aria-hidden="true" focusable="false">
            @if($isWork)
                <path d="M20.8 4.7a5.5 5.5 0 0 0-7.8 0l-1 1-1-1a5.5 5.5 0 0 0-7.8 7.8L12 21l8.8-8.5a5.5 5.5 0 0 0 0-7.8Z"/>
            @else
                <path d="M7 10v11m0-11H4a1 1 0 0 0-1 1v9a1 1 0 0 0 1 1h3m0-11 5-7c2 0 3 2 2 4l-1 3h6a2 2 0 0 1 2 2.4l-1.5 7a2 2 0 0 1-2 1.6H7"/>
            @endif
        </svg>
        @if($tag !== 'span')<span class="reaction-label">Like</span>@else<span class="visually-hidden">Likes</span>@endif
        <span data-reaction-count>{{ $record->reactions_count }}</span>
    </{{ $tag }}>
    @if($canReact)<span data-reaction-status role="status"></span>@endif
</div>
