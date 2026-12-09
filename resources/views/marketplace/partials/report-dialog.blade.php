<button type="button" class="btn btn-outline-danger" data-open-dialog="{{ $reportId }}" aria-haspopup="dialog">
    @include('layouts.partials.icon', ['icon' => 'flag']) Report
</button>
<dialog class="operation-dialog" id="{{ $reportId }}" aria-labelledby="{{ $reportId }}-heading"
    @if(old('report_dialog') === $reportId && $errors->has('reason')) data-auto-dialog @endif>
    <form method="dialog" class="dialog-close"><button class="btn btn-outline-primary" aria-label="Close">&times;</button></form>
    <h2 id="{{ $reportId }}-heading">{{ $reportLabel }}</h2>
    <form class="form-grid" action="{{ $reportUrl }}" method="POST">@csrf
        <input type="hidden" name="report_dialog" value="{{ $reportId }}">
        <label>{{ $reportPrompt }}
            <textarea class="form-control" name="reason" rows="3" minlength="{{ $reportMin }}" maxlength="{{ $reportMax }}" required>{{ old('report_dialog') === $reportId ? old('reason') : '' }}</textarea>
        </label>
        @if(old('report_dialog') === $reportId)
            @error('reason') <p class="text-danger">{{ $message }}</p> @enderror
        @endif
        <button class="btn btn-danger">Send report</button>
    </form>
</dialog>
