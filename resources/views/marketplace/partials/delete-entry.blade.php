@if($trigger ?? true)
    <button type="button" @class(['btn btn-outline-danger', 'profile-edit-icon' => ($iconOnly ?? false)])
        data-open-dialog="{{ $dialogId }}" @if($iconOnly ?? false) aria-label="Delete {{ $entryLabel }}" title="Delete {{ $entryLabel }}" @endif>
        @if(($withIcon ?? false) || ($iconOnly ?? false)) @include('layouts.partials.icon', ['icon' => 'delete']) @endif
        @unless($iconOnly ?? false) Delete {{ $entryLabel }} @endunless
    </button>
@endif
<dialog class="operation-dialog" id="{{ $dialogId }}" aria-labelledby="{{ $dialogId }}-heading">
    <form method="dialog" class="dialog-close"><button class="btn btn-outline-primary" aria-label="Close">×</button></form>
    <h2 id="{{ $dialogId }}-heading">Delete this {{ $entryLabel }}?</h2>
    @isset($deleteHint)<p>{{ $deleteHint }}</p>@endisset
    <form class="form-grid" method="POST" action="{{ $deleteUrl }}">@csrf @method('DELETE')
        @foreach($deleteFields ?? [] as $name => $value)<input type="hidden" name="{{ $name }}" value="{{ $value }}">@endforeach
        <label class="choice"><input type="checkbox" name="confirmation" value="1" required> I confirm this deletion.</label>
        <button class="btn btn-danger">Delete {{ $entryLabel }}</button>
    </form>
</dialog>
