@if($value)
    @php($format = $format ?? 'datetime')
    <time datetime="{{ $value->toIso8601String() }}" data-local-time="{{ $format }}">{{ $value->copy()->setTimezone(\App\Support\LocalTime::zone(request()))->format(match ($format) {
        'time' => 'H:i', 'short-date' => 'M j', 'date' => 'M j, Y', 'day' => 'l, M j, Y', default => 'M j, Y · H:i',
    }) }}</time>
@else
    {{ $fallback ?? '—' }}
@endif
