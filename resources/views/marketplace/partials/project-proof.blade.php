@if($editing || $proofItems)
    @php
        $types = \App\Services\ProofMedia::TYPES;
        $groups = ['Images'=>['image'],'Documents'=>['text','pdf'],'3D and 360°'=>['model','panorama'],'Audio and video'=>['audio','video'],'ZIP'=>['zip']];
        $limit = \App\Services\ProjectProofs::MAX;
        $count = count($proofItems);
    @endphp
    <section id="project-proof">
        <div class="section-head">
            <div><h2>Latest previews</h2><small data-count aria-live="polite">{{ $count }} previews</small></div>
            <div class="actions">
            <label class="proof-sort">Sort <select data-sort><option value="desc">Newest first</option><option value="asc">Oldest first</option></select></label>
            @if($proofItems && auth()->id() === $project->freelancer_id && auth()->user()->role === 'freelancer')
                <button type="button" class="btn btn-outline-primary" title="Screenshot mode" aria-label="Screenshot mode" data-shot-mode aria-pressed="false"><svg aria-hidden="true" width="19" height="19" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7" fill="none"><path d="M3 6h4l2-3h6l2 3h4a1 1 0 0 1 1 1v12a1 1 0 0 1-1 1H3a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1Z"/><circle cx="12" cy="13" r="4"/></svg></button>
            @endif
            @if($editing)<button type="button" class="btn btn-outline-primary" data-add-proof @disabled(count($proofItems) >= \App\Services\ProjectProofs::MAX)>+ Add preview</button>@endif
        </div></div>
        <p hidden data-shot-help role="status">Use Windows + Shift + S, Shift + Command + 4 on Mac, or your phone’s screenshot shortcut. Press Esc to exit this mode.</p>
        <p class="proof-note"><strong>Preview only.</strong> Original delivery files unlock after final payment. @if($editing)You can edit or remove previews until delivery.@endif</p>
        <div class="actions proof-filters">
            @foreach(['All'=>array_keys($types)]+$groups as $label=>$kinds)
                @php
                    $amount = count(array_intersect(array_column($proofItems,'kind'),$kinds));
                @endphp
                @if($amount)<button type="button" data-filter="{{ implode(',', $kinds) }}" aria-pressed="{{ $loop->first?'true':'false' }}">{{ $label }} {{ $amount }}</button>@endif
            @endforeach
        </div>
        @if($editing)
            @foreach(['proof','revision','title','media','sample','frames','pages','pages.*','kind'] as $key)
                @error($key)<p role="alert">{{ $message }}</p>@enderror
            @endforeach
            <dialog class="operation-dialog" data-editor aria-labelledby="proof-heading">
            <div class="section-head"><h2 id="proof-heading">Add preview</h2><button type="button" class="btn btn-outline-primary" data-close aria-label="Close">×</button></div>
            <form data-proof-form data-no-draft class="form-grid" method="post" enctype="multipart/form-data" action="{{ route('projects.proof.store', $project) }}">
                @csrf
                <input type="hidden" name="proof" disabled>
                <input type="hidden" name="revision" disabled>
                <label>Preview title<input name="title" class="form-control" maxlength="90" required placeholder="e.g. Dusk bottle · First concept"></label>
                <label>Format<select class="form-select" name="kind">
                    @foreach($types as $value=>$label)<option value="{{ $value }}">{{ $label }}</option>@endforeach
                </select></label>
                <p class="text-muted" data-help></p>
                <label data-upload>Preview source<input class="form-control" type="file" data-source required></label>
                <label hidden data-writing>Text<textarea class="form-control" rows="5" name="sample" minlength="20" maxlength="30000" disabled></textarea></label>
                <p role="status" data-form-status></p>
                <div class="actions">
                    <button type="submit" class="btn btn-primary">Share preview</button>
                    <button type="button" class="btn btn-outline-primary" data-cancel-proof>Cancel</button>
                </div>
            </form></dialog>
        @endif
        <div class="proof-gallery">
        @foreach(array_reverse($proofItems,true) as $id=>$item)
            @php
                $added = $item['added'] ?? @filemtime(Storage::disk('local')->path($item['files'][0]));
                $urls = [];
                foreach (array_keys($item['files']) as $index) {
                    $urls[] = URL::temporarySignedRoute('projects.proof', now()->addMinutes(30), [
                        'project'=>$project,'proof'=>$id,'revision'=>$item['revision'],'page'=>$index,
                    ]);
                }
            @endphp
            <article data-proof-item="{{ $id }}" data-revision="{{ $item['revision'] }}" data-kind="{{ $item['kind'] }}">
                <button type="button" class="proof-thumb" aria-label="Open {{ $item['title'] }}">
                    @if(in_array($item['kind'],['image','panorama','pdf']))
                        <img loading="lazy" src="{{ $urls[0] }}" alt="">
                    @elseif($item['kind']==='video')
                        <video muted playsinline preload="metadata" src="{{ $urls[0] }}#t=0.1"></video>
                    @elseif($item['kind']==='model')
                        <canvas width="384" height="384"></canvas>
                    @else
                        <b>{{ ['audio'=>'▂▅▇▃▆▂','text'=>'Aa','zip'=>'ZIP'][$item['kind']] }}</b>
                    @endif
                    <span>{{ $item['kind']==='image'?'Image':$types[$item['kind']] }}</span>
                    @if($loop->first)<em>New</em>@endif
                </button>
                <h3>{{ $item['title'] }}</h3>
                @if($added)<small>Added @include('layouts.partials.local-time',['value'=>\Illuminate\Support\Carbon::createFromTimestamp($added)])</small>@endif
                <dialog class="operation-dialog proof-view" aria-label="{{ $item['title'] }}">
                <div class="section-head"><strong>{{ $item['title'] }}</strong><button type="button" class="btn btn-outline-primary" data-close aria-label="Close">×</button></div>
                @switch($item['kind'])
                    @case('model')
                        <div class="mx-auto w-100 position-relative" style="max-width:384px">
                            <canvas class="d-block w-100 rounded-4" style="touch-action:pan-y pinch-zoom;cursor:grab;user-select:none" width="384" height="384" data-frames="{{ $urls[0] }}" tabindex="0" aria-label="Watermarked preview. Drag or use arrow keys to rotate. Press Space to pause or resume."></canvas>
                            <small data-rotate-hint><span aria-hidden="true">↔</span> Drag to rotate</small>
                        </div>
                        @break
                    @case('panorama')
                        <button type="button" class="btn btn-outline-primary" data-panorama data-viewer="panorama" data-src="{{ $urls[0] }}">Look around 360°</button>
                        @break
                    @case('video')
                        <video controls playsinline preload="metadata" src="{{ $urls[0] }}"></video>
                        @break
                    @case('audio')
                        <audio controls preload="metadata" src="{{ $urls[0] }}"></audio>
                        @break
                    @case('text')
                    @case('zip')
                        <pre data-excerpt="{{ $urls[0] }}">Loading preview…</pre>
                        @break
                    @default
                        <div class="proof-pages">
                        @foreach($urls as $url)
                            <img loading="lazy" src="{{ $url }}" alt="{{ $item['title'] }} · {{ $loop->iteration }}">
                        @endforeach
                        </div>
                @endswitch
                <small role="status" data-proof-status></small>
                </dialog>
                @if($editing)
                    <div class="actions">
                        <button type="button" class="btn btn-outline-primary" data-edit-proof>Edit</button>
                        <button type="button" class="btn btn-outline-danger" aria-label="Delete preview" title="Delete preview" data-delete-proof><svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M3 6h18M9 6V3h6v3M6 6l1 15h10l1-15M10 10v7m4-7v7"/></svg></button>
                    </div>
                    <form method="post" hidden action="{{ route('projects.proof.destroy', [$project,$id]) }}">
                        @csrf @method('DELETE')
                        <input type="hidden" name="revision" value="{{ $item['revision'] }}">
                        <p>Remove this preview for both of you?</p>
                        <div class="actions">
                            <button class="btn btn-danger">Confirm delete</button>
                            <button type="button" class="btn btn-outline-primary" data-keep-proof>Cancel</button>
                        </div>
                    </form>
                @endif
            </article>
        @endforeach
        </div>
        @unless($count)<p>Share your first preview for feedback.</p>@endunless
        <div class="panel proof-bottom">
            @if($editing)<div>{{ $count }} of {{ $limit }} previews used <span>{{ $limit-$count }} left</span><progress value="{{ $count }}" max="{{ $limit }}"></progress></div>@endif
            <button type="button" hidden data-more class="btn btn-outline-primary">View all</button>
        </div>
    </section>
    <script type="module" src="{{ \App\Support\PageAsset::url('js/project-proof.js', '?v=gallery4') }}"></script>
    @endif
