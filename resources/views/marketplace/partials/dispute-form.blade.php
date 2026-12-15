<form method="POST" class="form-grid" action="{{ route('tickets.store', $project) }}">@csrf
    <p>Opening a dispute pauses project payments and settlement until support reviews the case.</p>
    <label>Issue
        <select name="category" class="form-select" required>
            <option value="scope">Scope, delivery or communication</option>
            @if(auth()->id() === $project->freelancer_id && $project->canDisputeNonpayment())
                <option value="nonpayment" @selected(old('category') === 'nonpayment')>Unpaid final balance</option>
            @endif
        </select>
    </label>
    @if(auth()->id() === $project->freelancer_id && $project->status === 'awaiting_final_payment' && !$project->canDisputeNonpayment())
        <small>Unpaid balance disputes become available 72 hours after delivery.</small>
    @endif
    <label>Tell support what happened<textarea name="reason" class="form-control" rows="4" maxlength="5000" required>{{ old('reason') }}</textarea></label>
    <button class="btn btn-primary">{{ $ticket ? 'Reopen dispute' : 'Open support ticket' }}</button>
</form>
