<section class="panel" aria-label="{{ $label }}">
    <h3>{{ $label }}</h3>
    <div @if($values->count() > 10) class="chart-scroll" tabindex="0" role="region" aria-label="{{ $label }} values" @endif>
    @php($maximum = max(1, $values->max()))
    @forelse($values as $period => $total)
        @php($displayValue = ($displayUsd ?? false) ? '$'.number_format($total / 100, 2) : $total)
        <label class="d-block">{{ $period }} · {{ $displayValue }}<meter class="chart-bar" min="0" max="{{ $maximum }}" value="{{ $total }}">{{ $displayValue }}</meter></label>
    @empty <p>No data for this period.</p> @endforelse
    </div>
</section>
