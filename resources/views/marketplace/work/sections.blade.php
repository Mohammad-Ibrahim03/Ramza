@php
    $groups = $pieces->reject(fn($part) => $part === $idea)
        ->chunkWhile(fn($part, $key, $group) => ($part->type === 'audio' && $group->last()->type === 'audio') || in_array($part->type,['image','video']) && in_array($group->last()->type,['image','video']));
    $palette = $pieces->firstWhere('type','palette');
    $swatches = \App\Support\PortfolioPresentation::colours($palette?->content);
@endphp
@foreach($groups as $group)
    @php
        $first = $group->first();
        $caption = trim($first->metadata['caption'] ?? '');
        if ($first->type === 'palette') {
            $swatches = \App\Support\PortfolioPresentation::colours($first->content);
            $roles = \App\Support\PortfolioPresentation::roles($caption,$swatches,$digital || $states);
        }
    @endphp
    @if($first->type === 'audio')
        @include('marketplace.work.tracks')
        @continue
    @elseif($first->type === 'palette' && $roles)
        @include('marketplace.work.tokens')
        @continue
    @elseif(isset($states[$first->id]))
        @include('marketplace.work.states')
        @continue
    @elseif(!$spatial && $group->count() === 1 && $first->type === 'video')
        <section class="case-section">
            <div class="case-line"><h2>{{ $caption ?: $item->title }}</h2><small>Video</small></div>
            @include('marketplace.work.film',['block'=>$first])
        </section>
        @continue
    @endif
    @if($spatial && $group->count() === 1 && in_array($group->first()->type,['model','panorama','image','video']))
        @include('marketplace.work.spatial',['block'=>$group->first()])
        @continue
    @endif
    @php($gallery = in_array($group->first()->type,['image','video']))
    <section class="case-section">
        @if($gallery)<h2>Gallery</h2>@endif
        <div @class(['case-gallery'=>$gallery])>
            @foreach($group as $block)
                <figure>
                    @unless($gallery)
                        <div class="case-line">
                            <h2>{{ $caption ?: ucfirst($block->type) }}</h2>
                            @if($block->type==='palette')<small>Colour palette</small>@endif
                        </div>
                    @endunless
                    @include('marketplace.work.block')
                    @if($gallery && filled($block->metadata['caption'] ?? null))<figcaption>{{ $block->metadata['caption'] }}</figcaption>@endif
                </figure>
            @endforeach
        </div>
    </section>
@endforeach
