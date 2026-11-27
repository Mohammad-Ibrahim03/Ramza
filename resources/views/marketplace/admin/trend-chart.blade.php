<figure @class(['panel admin-trend', 'admin-trend-'.$accent, 'admin-event-trend' => $unit === 'events'])>
    <figcaption><h3>{{ $label }}</h3><p>{{ ucfirst($unit) }} · selected period</p></figcaption>
    @php($maximum = max(1, $values->max()))
    @if($values->isNotEmpty())
        <ul tabindex="0" aria-label="{{ $label }} values">
            @foreach($values as $category => $value)
                <li><span>{{ $unit === 'events' ? Str::headline($category) : $category }}</span><strong>{{ number_format($value, $unit === 'seconds' ? 1 : 0) }}</strong>
                    <span class="admin-trend-track" aria-hidden="true"><span style="--bar-fill: {{ 100 * $value / $maximum }}%"></span></span>
                </li>
            @endforeach
        </ul>
    @else <p>No data for this period.</p> @endif
</figure>
