@php($picture = $person->portraitUrl())
<span class="person-avatar" aria-hidden="true" @unless($picture) style="{{ \App\Support\DisplayPreferences::gradient($person) }}" @endunless>
    @if($picture)
        <img src="{{ $picture }}" alt="" width="48" height="48" loading="lazy">
    @else
        {{ str($person->full_name)->explode(' ')->filter()->take(2)->map(fn ($name) => mb_substr($name, 0, 1))->implode('') }}
    @endif
</span>
