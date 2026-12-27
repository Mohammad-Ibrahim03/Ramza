<section class="panel final-delivery">
    @if($files->contains('preview_url', '!=', null))
        <div class="final-media">
            @foreach($files->sortByDesc('version') as $file)
                @if($file->preview_url)
                    <img src="{{ ($staffView ?? false) ? route('admin.projects.preview', [$project, $file]) : URL::temporarySignedRoute('projects.preview', now()->addMinutes(10), [$project, $file]) }}" alt="Version {{ $file->version }} preview">
                @endif
            @endforeach
        </div>
    @endif
    <div class="final-info">
        <h2>Delivery</h2>
        @if($files->isEmpty())<p>No deliverables recorded.</p>@endif
        @if($staffView ?? false){{ $deliverables->links() }}@endif
        @foreach($files->sortByDesc('version') as $file)
            <div class="actions"><span class="pill">Version {{ $file->version }}</span>
            @if($canDownload)<a class="btn btn-primary" href="{{ URL::temporarySignedRoute('projects.download', now()->addMinutes(10), [$project, $file]) }}">Download original (ZIP)</a>
            @else<span class="pill">Original unavailable</span>@endif</div>
        @endforeach
        <div class="final-deadline">Deadline<strong>@include('layouts.partials.local-time', ['value' => $project->deadline_at])</strong></div>
        @if(!($staffView ?? false) && $invoice && auth()->id() === $project->client_id && $files->isNotEmpty())
            <a class="btn btn-outline-primary mt-3" href="{{ route('projects.delivery-review', $project) }}">Review latest delivery</a>
        @endif
    @if(!($staffView ?? false) && $invoice && auth()->id() === $project->freelancer_id && (!$ticket || $ticket->wasResumed()) && $files->contains(fn ($file) => $file->preview_url))
        <form class="final-add" method="POST" action="{{ route('portfolio.completed', $project) }}">@csrf
            <button class="btn {{ $settled ? 'btn-primary' : 'btn-outline-primary' }}">Add preview to My Work</button>
            <small>Show this project in your portfolio.</small>
        </form>
    @endif
    </div>
</section>
