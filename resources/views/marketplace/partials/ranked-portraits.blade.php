@php
    $media = ['visual'=>'Visual','audio'=>'Audio','written'=>'Written'];
    $categories = ['written'=>['writing'], 'audio'=>['audio'], 'visual'=>['design','architecture','video','art','photography','digital']];
@endphp
<div class="people-deck">
@foreach($media as $key => $label)
    @php
        $people = $rankedGroups->get($key, collect());
        $available = $services->whereIn('id', $people->flatMap(fn($p) => $p->serviceIds));
        $available = $available->whereIn('category', $categories[$key]);
        $tags = $available->sortBy('name')->groupBy('category')->map->first()->concat($available)->unique('id')->take(5);
        $more = route('talent.index', match($key) {
            'written'=>['category'=>'writing'], 'audio'=>['category'=>'audio'], default=>[],
        });
    @endphp
    <section class="people-panel" @if($loop->first) data-active @endif>
        <img class="medium-cover" src="/demo-media/craft-{{ match($key) { "visual"=>"art", "written"=>"writing", default=>"audio" } }}.webp" alt="" loading="lazy">
        <h3><button type="button" id="trigger-{{ $key }}" data-medium="{{ $key }}" aria-expanded="{{ $loop->first ? 'true' : 'false' }}" aria-controls="people-{{ $key }}">
            <small>0{{ $loop->iteration }}</small><span>{{ $label }}</span><i aria-hidden="true"></i>
        </button></h3>
        <div class="people-body" id="people-{{ $key }}" role="region" aria-labelledby="trigger-{{ $key }}" @unless($loop->first) inert @endunless>
            <div class="people-content">
                <a class="people-more" href="{{ $more }}">Show more ↗</a>
                <div class="skill-tags" role="group" aria-label="Filter these profiles by service">
                    <button type="button" data-skill="" aria-pressed="true">All</button>
                    @foreach($tags as $tag)
                        <button type="button" data-skill="{{ $tag->id }}" aria-pressed="false">{{ $tag->name }}</button>
                    @endforeach
                </div>
                <div class="portrait-row" aria-live="polite">
        @forelse($rankedGroups->get($key, []) as $person)
            <a class="portrait-link" data-skills="{{ $person->serviceIds->join(' ') }}" href="{{ \App\Support\ProfileUrl::to($person->user_id) }}" data-profile-impression="{{ $person->user_id }}">
                @if($person->avatar)
                    <img loading="lazy" @if($variants = \App\Support\ResponsiveImage::srcset($person->avatar, [360,720])) srcset="{{ $variants }}" sizes="(max-width: 600px) 70vw, 480px" @endif decoding="async" src="{{ $person->avatar }}" alt="" width="480" height="640">
                @else
                    <span aria-hidden="true" class="portrait-letters" style="{{ $person->gradient ?? '' }}">{{ str($person->full_name)->explode(' ')->filter()->take(2)->map(fn ($part) => mb_substr($part,0,1))->implode('') }}</span>
                @endif
                <span class="portrait-tags">
                    @if($person->boost)<span>Featured</span>@endif
                    @if($person->has_badge)<span>Verified</span>@endif
                </span>
                <span class="portrait-info">
                    <strong>{{ $person->full_name }}</strong>
                    <span class="portrait-score">
                        @if($person->rating_count)
                            <b aria-hidden="true">★</b> {{ $person->rating_avg }}/5 ({{ number_format($person->rating_count) }} {{ Str::plural('review', $person->rating_count) }})
                        @else
                            New
                        @endif
                    </span>
                    <span>{{ $person->headline ?: 'Independent creative' }}</span>
                    <span class="portrait-foot"><span>{{ ucfirst($person->rank) }} · {{ $person->city ?? 'Jordan' }}</span><span>View profile ↗</span></span>
                </span>
            </a>
        @empty
            <p>No public profiles in this category yet.</p>
        @endforelse
                </div>

            </div>
        </div>
    </section>
@endforeach
</div>
