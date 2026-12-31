<span class="{{ $class }}" aria-hidden="true" @unless($avatar) style="{{ \App\Support\DisplayPreferences::gradient($user) }}" @endunless>
    @if($avatar)
        <img @if($variants = \App\Support\ResponsiveImage::srcset($avatar, [192,360,720])) srcset="{{ $variants }}" sizes="192px" @endif decoding="async" src="{{ $avatar }}" alt="" width="384" height="384">
    @else
        {{ str($user->full_name)->explode(' ')->filter()->take(2)->map(fn ($name) => mb_substr($name, 0, 1))->implode('') }}
    @endif
</span>
