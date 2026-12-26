<dialog class="terms-dialog" id="edit-{{ $field }}" aria-labelledby="{{ $field }}-heading" @if($errors->has($field)) data-auto-dialog @endif>
    <div class="terms-dialog-header"><h2 id="{{ $field }}-heading">{{ $heading }}</h2><form method="dialog"><button class="round-arrow" aria-label="Close">&times;</button></form></div>
    <div class="terms-dialog-body"><form class="form-grid" method="POST" enctype="multipart/form-data" action="{{ route('account.update') }}">@csrf @method('PATCH')
        <label>Choose an image<input class="form-control" type="file" name="{{ $field }}" accept="image/jpeg,image/png,image/webp" required></label>
        <button class="btn btn-primary">Save image</button>
    </form>
    @if($field === 'avatar')
        @include('marketplace.partials.avatar-picker')
    @endif
    </div>
</dialog>
