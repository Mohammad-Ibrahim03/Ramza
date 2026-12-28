@php($src = $field === 'cover' ? $cover : $portrait)
<div class="editor-picture" data-picture="{{ $field }}" data-brand="{{ $field==='cover' ? ($details['brand'] ?? 'classic') : 'classic' }}">
    <span>{{ $field==='cover' ? 'Cover photo' : mb_substr($displayName,0,1) }}</span>
    <img @if($src) src="{{ $src }}" @endif alt="">
</div>
