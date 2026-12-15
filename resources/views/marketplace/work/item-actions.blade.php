<div class="actions portfolio-owner-actions">
    <a class="btn btn-outline-primary" href="{{ route('blocks.edit',$item) }}">Edit content</a>
    <button class="btn btn-outline-primary profile-edit-icon" type="button" data-open-dialog="edit-work-{{ $item->id }}" aria-label="Edit details" title="Edit details">
        @include('layouts.partials.icon', ['icon' => 'edit'])
    </button>
    <dialog class="operation-dialog" id="edit-work-{{ $item->id }}" aria-label="Edit portfolio item"
        @if(old('editing_item') === $item->id && ($errors->has('title') || $errors->has('description'))) data-auto-dialog @endif>
        <form method="dialog" class="dialog-close"><button class="btn btn-outline-primary" aria-label="Close">&times;</button></form>
        <h2>Edit portfolio item</h2>
        <form class="form-grid" method="POST" action="{{ route('portfolio.items.update', $item) }}">@csrf @method('PATCH')
            <input type="hidden" name="editing_item" value="{{ $item->id }}">
            <label>Title<input class="form-control" name="title" maxlength="150" value="{{ old('editing_item') === $item->id ? old('title') : $item->title }}" required></label>
            <label>Description<textarea class="form-control" name="description" maxlength="2500" rows="4">{{ old('editing_item') === $item->id ? old('description') : $item->description }}</textarea></label>
            <input type="hidden" name="is_public" value="0">
            <label class="choice"><input type="checkbox" name="is_public" value="1" @checked(old('editing_item') === $item->id ? old('is_public') : $item->is_public)> Show in public portfolio</label>
            <div class="actions">
                <button class="btn btn-primary">Save work</button>
                @unless(isset($profileLayout))
                    <button class="btn btn-outline-danger" type="button" data-open-dialog="delete-work-{{ $item->id }}">Delete item</button>
                @endunless
            </div>
        </form>
    </dialog>
    @include('marketplace.partials.delete-entry', ['dialogId' => 'delete-work-'.$item->id, 'deleteUrl' => route('portfolio.items.destroy', $item), 'entryLabel' => 'portfolio item',
        'trigger' => isset($profileLayout), 'iconOnly' => true,
        'deleteFields' => isset($profileLayout) ? ['profile_view' => '1', 'layout' => $profileLayout] : []])
</div>
