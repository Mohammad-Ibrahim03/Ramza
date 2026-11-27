<section class="panel"><h2>Add portfolio work</h2>
    <form class="form-grid" method="POST" action="{{ route('portfolio.store') }}" enctype="multipart/form-data">@csrf
        <label>Title<input class="form-control" name="title" maxlength="150" required></label>
        <label>Description<textarea class="form-control" name="description" maxlength="2500"></textarea></label>
        <label>Media type<select class="form-select" name="media_kind"><option value="image">Image</option><option value="link">External link</option><option value="video_embed">Video embed</option></select></label>
        <label>HTTPS media URL<input class="form-control" type="url" name="media_url"></label>
        <label>Or upload an image<input type="file" name="image" accept=".png,.jpg,.jpeg,.webp"></label>
        <label>Completed project (optional)<select class="form-select" name="project_id"><option value="">Independent work</option>@foreach($projects as $project)<option value="{{ $project->id }}">{{ $project->proposal?->displayTitle() ?? 'Untitled project' }}</option>@endforeach</select></label>
        <label class="choice"><input type="checkbox" name="is_public" value="1" checked> Publish this item</label>
        <button class="btn btn-primary">Add work</button>
    </form>
</section>