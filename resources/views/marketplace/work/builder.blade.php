@extends('layouts.app')
@section('title', 'Project sections')
@include('marketplace.work.assets')
@push('styles')
<link rel="stylesheet" href="{{ \App\Support\PageAsset::url('css/work-upload.css', '?v=sections2') }}">
@endpush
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
    <div class="work-steps">
        <span><b>1</b> Basics</span>
        <strong aria-current="step"><b>2</b> Project sections</strong>
    </div>
    <form class="work-editor" method="POST" data-studio-add enctype="multipart/form-data" action="{{ route('blocks.store',$item) }}">
        @csrf
        <div class="work-fields">
        <section class="panel">
            <div class="work-heading"><b>1</b><div><h2>Add a section</h2>Choose how to present this part of your work.</div></div>
            <label>Format<select name="type" class="form-select">
                @foreach(['image'=>'Image','compare'=>'Before & after','text'=>'Article or process notes','palette'=>'Colour palette','video'=>'Video','audio'=>'Audio','pdf'=>'PDF document','model'=>'3D model','panorama'=>'360 panorama'] as $type=>$label)
                    <option value="{{ $type }}" @selected(old('type')===$type)>{{ $label }}</option>
                @endforeach
            </select></label>
            <label>Caption<input class="form-control" name="caption" maxlength="180" value="{{ is_string(old('caption')) ? old('caption') : '' }}"></label>
        </section>
        <section class="panel">
            <div class="work-heading"><b>2</b><div><h2>Section content</h2><span data-format-note></span></div></div>
            @foreach(['file'=>'Media file','after'=>'After image'] as $name=>$title)
                <label>{{ $title }}
                    <span class="work-drop">
                        <input type="file" name="{{ $name }}" @if($name === 'after') accept=".jpg,.jpeg,.png,.webp" @endif>
                        <svg aria-hidden="true" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 20h16M12 16V3m-6 6 6-6 6 6"/></svg>
                        <span data-filename>No file chosen</span>
                        <strong>Choose file</strong>
                    </span>
                </label>
            @endforeach
            <label>Content<textarea name="content" dir="auto" class="form-control" rows="6" maxlength="30000">{{ old('content') }}</textarea></label>
            <small class="work-tip" data-tip="palette">For named colours, use a caption like "Tokens: Ink, Action, Surface" in colour order.</small>
            <small class="work-tip" data-tip="text">For interaction cards, add one state per line, e.g. "Default: Save" and "Loading: Saving changes".</small>
        </section>
        </div>
        <div class="work-actions">
            <section class="panel">
                <h2>Section preview</h2>
                <div class="work-sample">
                    <div><span data-placeholder></span><img hidden alt="Section preview"></div>
                    <strong data-title></strong>
                    <small data-service></small>
                </div>
            </section>
            <button class="btn btn-primary" @disabled($item->blocks->count() >= 24)>Add section</button>
            <div class="panel">
                <strong>{{ $item->blocks->count() }} / 24 sections</strong>
                @if($item->blocks->isNotEmpty())
                    <a href="#arrange-work" class="text-link">Arrange content &darr;</a>
                @else
                    <span>Saved sections will appear below.</span>
                @endif
            </div>
        </div>
    </form>
    @if($item->blocks->isNotEmpty())
    <form class="panel work-order" id="arrange-work" method="POST" action="{{ route('blocks.arrange',$item) }}" data-studio-order>@csrf @method('PATCH')
        <div class="work-heading"><b>3</b><div><h2>Arrange content</h2>Drag sections or use the arrows. Save changes before adding another section.</div></div>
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

