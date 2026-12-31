@php($picture = $person->portraitUrl())
<span class="person-avatar" aria-hidden="true" @unless($picture) style="{{ \App\Support\DisplayPreferences::gradient($person) }}" @endunless>
    @if($picture)
        <img @if($variants = \App\Support\ResponsiveImage::srcset($picture, [96,192])) srcset="{{ $variants }}" sizes="48px" @endif decoding="async" src="{{ $picture }}" alt="" width="48" height="48" loading="lazy">
    @else
        {{ str($person->full_name)->explode(' ')->filter()->take(2)->map(fn ($name) => mb_substr($name, 0, 1))->implode('') }}
    @endif
</span>
