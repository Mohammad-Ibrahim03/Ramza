<span class="person-avatar" aria-hidden="true">
    @if($picture = $person->portraitUrl())
        <img src="{{ $picture }}" alt="" width="48" height="48" loading="lazy">
    @else
        {{ str($person->full_name)->explode(' ')->filter()->take(2)->map(fn ($name) => mb_substr($name, 0, 1))->implode('') }}
    @endif
</span>
