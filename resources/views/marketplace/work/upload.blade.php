@push('styles')
<script type="module" src="{{ asset('js/work-upload.js') }}"></script>
@endpush
<section class="panel">
    <form data-work-upload class="form-grid" method="POST" action="{{ route('portfolio.store') }}" enctype="multipart/form-data">@csrf
        <label>Title<input class="form-control" name="title" maxlength="150" required></label>
        <label>Description<textarea class="form-control" name="description" maxlength="2500"></textarea></label>
        <label>Service<select class="form-select" name="service_id"><option value="">Other</option>@foreach($services as $service)<option value="{{ $service->id }}">{{ $service->name }}</option>@endforeach</select></label>
        <label>Media type<select class="form-select" name="media_kind"><option value="image">Image / project cover</option><option value="video">Upload video</option><option value="link">External link</option><option value="video_embed">Video embed</option></select></label>
        <label>HTTPS media URL<input class="form-control" type="url" name="media_url"></label>
        <label>Or upload an image (up to 8 MB)<input class="form-control" type="file" name="image" accept=".png,.jpg,.jpeg,.webp"></label>
        <label>Video file (MP4 or WebM, up to 30 MB)<input class="form-control" type="file" name="reel" accept="video/mp4,video/webm"></label>
        <label>Cover for videos or links (required for uploaded video, up to 8 MB)<input class="form-control" type="file" name="thumbnail" accept="image/jpeg,image/png,image/webp"></label>
        <small>For a multi-section project, start with an image and add video, 3D, 360°, audio, documents or process notes on the next screen.</small>
        <label>Completed project (optional)<select class="form-select" name="project_id"><option value="">Independent work</option>@foreach($projects as $project)<option value="{{ $project->id }}">{{ $project->proposal?->displayTitle() ?? 'Untitled project' }}</option>@endforeach</select></label>
        <label class="choice"><input type="checkbox" name="is_public" value="1"> Publish immediately (leave unchecked to preview privately)</label>
        <button class="btn btn-primary" name="builder" value="1">Continue to project sections &rarr;</button>
        <button class="btn btn-outline-primary">Save work</button>
    </form>
</section>
