<section @class(['case-section','track-list','single-track'=>$group->count()===1])>
    @if($group->count()>1)
        <div class="case-line"><h2>Listen</h2><small>{{ $group->count() }} tracks</small></div>
    @endif
    <div class="track-grid">
        @foreach($group as $track)
            @php($name = trim($track->metadata['caption'] ?? '') ?: $item->title)
            <article class="track-card">
                <div>
                    <div class="case-line"><strong>{{ $group->count()>1 ? 'Track '.$loop->iteration : 'Audio' }}</strong><small data-duration></small></div>
                    <h2>{{ $name }}</h2>
                </div>
                <audio controls preload="metadata" src="{{ route('blocks.show',$track) }}"></audio>
                <div class="track-player" hidden>
                    <button type="button" aria-label="Play {{ $name }}" data-name="{{ $name }}">&#9654;</button>
                    <div class="wave"><canvas width="800" height="120" aria-hidden="true"></canvas>
                        <input type="range" min="0" max="1000" value="0" aria-label="Seek {{ $name }}">
                    </div>
                </div>
                <small class="track-time"><span data-clock>0:00</span><span data-duration>--:--</span></small>
            </article>
        @endforeach
    </div>
</section>
