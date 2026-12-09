<form method="POST" action="{{ route('projects.tip', $tipProject) }}" class="form-grid">
    @csrf
    <label>Tip for {{ $tipTitle }} ({{ $tipCurrency }})
        <input class="form-control" name="tip_amount" type="number" min="0.50" max="999999.99" step=".01"
            inputmode="decimal" value="{{ old('tip_amount') }}" placeholder="10.00" required>
    </label>
    <button class="btn btn-primary">Continue to checkout</button>
</form>
