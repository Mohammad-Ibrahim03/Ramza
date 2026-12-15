@foreach(['avatar'=>'profile photo', 'cover'=>'cover'] as $field => $label)
    @continue($field === 'cover' && !$allowCover)
    <label>Replace {{ $label }}<input class="form-control" type="file" name="{{ $field }}" accept="image/jpeg,image/png,image/webp"></label>
    @if(Storage::disk('local')->exists('account-'.$field.'s/'.auth()->id()))
        <label class="choice">
            <input type="checkbox" name="remove_{{ $field }}" value="1" autocomplete="off">
            @include('layouts.partials.icon', ['icon'=>'delete']) Remove {{ $label }} on save
        </label>
    @endif
@endforeach
