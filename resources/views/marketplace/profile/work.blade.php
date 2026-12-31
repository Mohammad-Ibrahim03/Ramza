@include('marketplace.work.assets')
@push('styles')
<link rel="stylesheet" href="{{ \App\Support\PageAsset::url('css/project-story.css', '?v=layout2') }}">
@endpush
@php
    $portfolioUrl = \App\Support\ProfileUrl::to([$user->id, 'section'=>'portfolio', 'layout'=>$display, 'page'=>max(1,request()->integer('page',1))]);
    $kind = match($item->media_kind) { 'video_embed' => 'Motion', 'image' => 'Visual project', default => 'External project' };
    $separator = str_contains($item->title, ' / ') ? '/' : "\u{2014}";
    $titleParts = explode(" $separator ", $item->title, 2);
    $pieces = $item->blocks->where('type','!=','pdf');
    $spatial = $pieces->whereIn('type', ['model','panorama'])->isNotEmpty();
    $digital = strtolower($item->service?->category ?? '') === 'digital';
    $states = [];
    foreach ($pieces->where('type','text') as $text) {
        $rows = \App\Support\PortfolioPresentation::states($text->content ?? '', $digital);
        if ($rows) $states[$text->id] = $rows;
    }
    $idea = $pieces->first(fn($piece) => $piece->type === 'text' && !isset($states[$piece->id]));
    $story = trim((string) ($idea?->content ?? $item->description));
    $intro = preg_split('/(?<=[.!?])\s+|\R+/u', $story, 2);
    $words = count(preg_split('/\s+/u', $story, -1, PREG_SPLIT_NO_EMPTY));
    $added = $item->created_at?->format('M Y');
@endphp
<article @class(['portfolio-detail','case-story','case-spatial'=>$spatial,'case-sound'=>$pieces->contains('type','audio')]) data-work-id="{{ $item->id }}">
    <header>
        <div class="case-tags"><span>{{ $kind }}</span>
            @if($item->service)<span>{{ $item->service->name }}</span>@endif
            @if($isOwner)<span>{{ $item->is_public ? 'Public' : 'Private' }}</span>@endif
        </div>
        <h1 dir="auto">{{ $titleParts[0] }}@isset($titleParts[1]) <em>{{ $separator }}</em> {{ $titleParts[1] }}@endisset</h1>
        <div class="case-line">
            <a class="case-author" href="{{ \App\Support\ProfileUrl::to($user) }}">
                @include('marketplace.partials.user-avatar',['person'=>$user])
                <span><strong>{{ $user->full_name }}</strong><small>{{ $profile->headline ?: 'Independent creative' }} @if($added)&middot; Added {{ $added }}@endif</small></span>
            </a>
            <div class="case-actions">
                @if($item->is_public)
                    @include('marketplace.partials.reaction', ['record'=>$item,'icon'=>'heart','alignLeft'=>true,'action'=>route('portfolio.reaction',$item)])
                @endif
                @if($isOwner) @include('marketplace.work.item-actions', ['profileLayout'=>$display]) @endif
                @include('marketplace.work.contact')
            </div>
        </div>
    </header>
    <div class="case-cover">
            @if($item->media_kind === 'image')
                @php($cover = $item->storage_path ? route('portfolio.media', $item) : $item->coverPreview($item->media_url))
                <a href="{{ $cover }}" target="_blank" rel="noopener noreferrer" @class(['case-picture', 'case-wide' => $pieces->isNotEmpty()]) aria-label="Open full image of {{ $item->title }} in a new tab">
                    <img loading="eager" fetchpriority="high" src="{{ $cover }}" alt="{{ $item->title }}">
                </a>
            @elseif($item->hasLocalVideo())
                <div class="film-stage">
                    @include('marketplace.partials.demo-reel')
                    <button hidden type="button" aria-label="Play video">&#9654;</button>
                </div>
            @elseif($item->media_kind === 'video_embed')
                <iframe loading="lazy" src="{{ $item->media_url }}" title="{{ $item->title }}" referrerpolicy="strict-origin" allowfullscreen></iframe>
            @elseif($item->cover_url)
                <img loading="eager" fetchpriority="high" src="{{ $item->cover_url }}" alt="{{ $item->title }}">
            @else
                <a class="btn btn-primary" href="{{ $item->media_url }}" rel="noreferrer">Open external project &nearr;</a>
            @endif
    </div>
    <div @class(['case-info','case-compact'=>!$story && !$item->blocks->contains('type','pdf')])>
        @if($story || $item->blocks->contains('type','pdf'))
        <section class="case-idea">
            <div class="eyebrow">{{ $idea->metadata['caption'] ?? 'The idea' }}</div>
            @if($story)
                <h2 dir="auto">{{ $intro[0] }}</h2>
                @if(filled($intro[1] ?? null))<p dir="auto">{{ $intro[1] }}</p>@endif
            @endif
            <div class="case-actions">
                @if($words)<small>{{ $words }} {{ Str::plural('word',$words) }} &middot; {{ ceil($words/200) }} min read</small>@endif
                @include('marketplace.work.documents')
            </div>
        </section>
        @endif
        <aside class="case-facts">
            <h2>Project details</h2>
            <dl>
                @if($item->service)
                    <dt>Category</dt><dd>{{ ucfirst($item->service->category) }}</dd>
                    <dt>Discipline</dt><dd>{{ $item->service->name }}</dd>
                @else
                    <dt>Format</dt><dd>{{ $kind }}</dd>
                @endif
                @if($added)<dt>Added</dt><dd>{{ $added }}</dd>@endif
                @if($item->is_public)<dt>Likes</dt><dd data-story-likes>{{ $item->reactions_count }}</dd>@endif
            </dl>
            @if($idea && filled($item->description) && trim($item->description)!==$story)<p dir="auto">{{ $item->description }}</p>@endif
            @if($item->media_kind === 'link' && $item->cover_url)<a class="text-link" href="{{ $item->media_url }}" rel="noreferrer">Open external project &nearr;</a>@endif
        </aside>
    </div>
    @include('marketplace.work.sections')
    <footer class="case-line case-footer">
        <div><h2>Like this work?</h2><span>Explore more from {{ $user->full_name }}.</span></div>
        <div class="case-actions">
            <a class="btn btn-outline-primary page-back" href="{{ $portfolioUrl }}">Back to portfolio</a>
            @include('marketplace.work.contact')
        </div>
    </footer>
</article>
