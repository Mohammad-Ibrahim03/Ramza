@push('styles')
<link rel="stylesheet" href="{{ \App\Support\PageAsset::url('css/work-upload.css', '?v=sections2') }}">
<script type="module" src="{{ \App\Support\PageAsset::url('js/work-upload.js') }}"></script>
@endpush
<div class="work-steps">
    <strong aria-current="step"><b>1</b> Basics</strong>
    <span><b>2</b> Project sections</span>
</div>
<form data-work-upload class="work-editor" method="POST" action="{{ route('portfolio.store') }}" enctype="multipart/form-data">
    @csrf
    <div class="work-fields">
        <section class="panel">
            <div class="work-heading"><b>1</b><div><h2>Details</h2>Tell people what this work is.</div></div>
            <label>Title<input class="form-control" name="title" placeholder="e.g. Qahwa / A quieter morning" value="{{ old('title') }}" maxlength="150" required></label>
            <label>Description<textarea class="form-control" name="description" maxlength="2500" placeholder="What was the brief, and what did you do?">{{ old('description') }}</textarea></label>
            <label>Service<select class="form-select" name="service_id"><option value="">Other</option>@foreach($services as $service)<option value="{{ $service->id }}" @selected(old("service_id") == $service->id)>{{ $service->name }}</option>@endforeach</select></label>
        </section>
        <section class="panel">
            <div class="work-heading"><b>2</b><div><h2>Cover media</h2>This becomes the cover of your project.</div></div>
            <label>Media type
                <select class="form-select" name="media_kind">
                    @foreach(['image'=>'Image / project cover', 'video'=>'Upload video', 'link'=>'External link', 'video_embed'=>'Video embed'] as $kind => $name)
                        <option value="{{ $kind }}" @selected(old('media_kind') === $kind)>{{ $name }}</option>
                    @endforeach
                </select>
            </label>
            @foreach([
                'image' => ['Upload an image (up to 8 MB)', 'image/jpeg,image/png,image/webp'],
                'reel' => ['Video file (MP4 or WebM, up to 30 MB)', 'video/mp4,video/webm'],
                'thumbnail' => ['Cover for videos or links (required for uploaded video, up to 8 MB)', 'image/jpeg,image/png,image/webp'],
            ] as $field => [$label, $accept])
                <label>{{ $label }}
                    <span class="work-drop">
                        <input type="file" name="{{ $field }}" accept="{{ $accept }}">
                        <svg aria-hidden="true" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 20h16M12 16V3m-6 6 6-6 6 6"/></svg>
                        <span data-filename>No file chosen</span>
                        <strong>Choose file</strong>
                    </span>
                </label>
            @endforeach
            <small data-or>OR</small>
            <label>HTTPS media URL<input class="form-control" type="url" name="media_url" placeholder="https://" value="{{ old('media_url') }}"></label>
            <small class="work-tip" data-help-tip="cover">For a multi-section project, start with an image and add video, 3D, 360°, audio, documents or process notes on the next screen.</small>
        </section>
        <section class="panel">
            <div class="work-heading"><b>3</b><div><h2>Link to a project</h2>Optional.</div></div>
            <label>Completed project (optional)<select class="form-select" name="project_id"><option value="">Independent work</option>@foreach($projects as $project)<option value="{{ $project->id }}" @selected(old("project_id") == $project->id)>{{ $project->proposal?->displayTitle() ?? 'Untitled project' }}</option>@endforeach</select></label>
        </section>
    </div>
    <div class="work-actions">
        <section class="panel">
            <h2>Preview</h2>
            <div class="work-sample">
                <div><span data-placeholder>Cover image</span><img hidden alt="Cover preview"></div>
                <strong data-title>Untitled work</strong>
                <small data-service>Other</small>
            </div>
        </section>
        <label class="panel work-public">
            <span><strong>Publish immediately</strong>Leave off to preview privately.</span>
            <input type="checkbox" role="switch" name="is_public" value="1" @checked(old('is_public'))>
        </label>
        <button class="btn btn-primary" name="builder" value="1">Continue to project sections &rarr;</button>
        <button class="btn btn-outline-primary">Save work</button>
    </div>
</form>
