<section class="panel" aria-label="{{ $label }}">
    <h3>{{ $label }}</h3>
    <div @if($values->count() > 10) class="chart-scroll" tabindex="0" role="region" aria-label="{{ $label }} values" @endif>
    @php($maximum = max(1, $values->max()))
    @forelse($values as $period => $total)
        <label class="d-block">{{ $period }} · {{ $total }}<meter class="chart-bar" min="0" max="{{ $maximum }}" value="{{ $total }}">{{ $total }}</meter></label>
    @empty <p>No data for this period.</p> @endforelse
    </div>
</section>
