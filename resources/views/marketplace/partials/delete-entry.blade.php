@if($trigger ?? true)
    <button type="button" class="btn btn-outline-danger" data-open-dialog="{{ $dialogId }}">Delete {{ $entryLabel }}</button>
@endif
<dialog class="operation-dialog" id="{{ $dialogId }}" aria-labelledby="{{ $dialogId }}-heading">
    <form method="dialog" class="dialog-close"><button class="btn btn-outline-primary" aria-label="Close">×</button></form>
    <h2 id="{{ $dialogId }}-heading">Delete this {{ $entryLabel }}?</h2>
    <form class="form-grid" method="POST" action="{{ $deleteUrl }}">@csrf @method('DELETE')
        @foreach($deleteFields ?? [] as $name => $value)<input type="hidden" name="{{ $name }}" value="{{ $value }}">@endforeach
        <label class="choice"><input type="checkbox" name="confirmation" value="1" required> I confirm this deletion.</label>
        <button class="btn btn-danger">Delete {{ $entryLabel }}</button>
    </form>
</dialog>
