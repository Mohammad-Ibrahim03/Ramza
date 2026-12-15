@extends('layouts.app')
@section('title', 'Project sections')
@include('marketplace.work.assets')
@section('content')
<div class="work-create studio">
    <header class="panel">
        <a href="{{ route('portfolio.edit') }}#portfolio">&larr; My work</a>
        <p class="eyebrow">{{ $item->is_public ? 'Public · Changes go live when saved' : 'Private draft' }}</p>
        <h1>{{ $item->title }}</h1>
        <div class="actions">
            <a class="btn btn-outline-primary" target="_blank" rel="noopener" href="{{ \App\Support\ProfileUrl::to([$item->freelancer_id,'section'=>'portfolio','work'=>$item->id]) }}">Preview &nearr;</a>
            <form method="POST" action="{{ route('portfolio.visibility',$item) }}">@csrf @method('PATCH')
                <button class="btn btn-primary">{{ $item->is_public ? 'Make private' : 'Publish project' }}</button>
            </form>
        </div>
    </header>
    <section class="panel">
        <h2>Add a section</h2>
        <form method="POST" class="form-grid" data-studio-add enctype="multipart/form-data" action="{{ route('blocks.store',$item) }}">@csrf
            <label>Format<select name="type" class="form-select">
                @foreach(['image'=>'Image','compare'=>'Before & after','text'=>'Article or process notes','palette'=>'Colour palette','video'=>'Video','audio'=>'Audio','pdf'=>'PDF document','model'=>'3D model','panorama'=>'360 panorama'] as $type=>$label)
                    <option value="{{ $type }}" @selected(old('type')===$type)>{{ $label }}</option>
                @endforeach
            </select></label>
            <label>Caption<input class="form-control" name="caption" maxlength="180" value="{{ is_string(old('caption')) ? old('caption') : '' }}"></label>
            <small>For named colours, use a caption like "Tokens: Ink, Action, Surface" in colour order. For interaction cards, add a text section with one state per line, e.g. "Default: Save" and "Loading: Saving changes".</small>
            <p data-format-note></p>
            <label>Media file<input type="file" class="form-control" name="file"></label>
            <label>After image<input type="file" class="form-control" name="after" accept=".jpg,.jpeg,.png,.webp"></label>
            <label>Content<textarea name="content" dir="auto" class="form-control" rows="6" maxlength="30000">{{ old('content') }}</textarea></label>
            <button class="btn btn-primary">Add section</button>
        </form>
    </section>
    @if($item->blocks->isNotEmpty())
    <form class="panel form-grid" method="POST" action="{{ route('blocks.arrange',$item) }}" data-studio-order>@csrf @method('PATCH')
        <h2>Arrange content &middot; {{ $item->blocks->count() }}/24</h2>
        <p>Drag sections or use the arrows. Save changes before adding another section.</p>
        <div class="studio-list">
            @foreach($item->blocks as $block)
            <section draggable="true" class="panel">
                <input type="hidden" name="order[]" value="{{ $block->id }}">
                <div class="actions">
                    <strong>&#9776; {{ ucfirst($block->type) }}</strong>
                    <button type="button" class="btn btn-outline-primary" data-shift="-1" aria-label="Move up">&uarr;</button>
                    <button type="button" class="btn btn-outline-primary" data-shift="1" aria-label="Move down">&darr;</button>
                    <button class="btn btn-outline-danger" name="remove" value="{{ $block->id }}">@include('layouts.partials.icon', ['icon'=>'delete']) Delete</button>
                </div>
                <label>Caption<input class="form-control" name="caption[{{ $block->id }}]" value="{{ $block->metadata['caption'] ?? '' }}" maxlength="180"></label>
                @if($block->type==='text')
                    <textarea aria-label="Article" dir="auto" class="form-control" name="body[{{ $block->id }}]" rows="5" maxlength="30000" required>{{ $block->content }}</textarea>
                @else
                    @if($block->type === 'palette')
                        <label>Colours in display order (up to 10 HEX codes, separated by commas)
                            <input class="form-control" name="palette[{{ $block->id }}]" value="{{ old('palette.'.$block->id, $block->content) }}" pattern="#[a-fA-F0-9]{6}(?:\s*,\s*#[a-fA-F0-9]{6}){0,9}" required>
                        </label>
                    @endif
                    @include('marketplace.work.block')
                @endif
            </section>
            @endforeach
        </div>
        <button class="btn btn-primary">Save changes</button>
    </form>
    @endif
</div>
@endsection
