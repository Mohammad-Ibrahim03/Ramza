@php
    $disciplines = $services->groupBy('category')->values();
    $visuals = [
        'design' => ['Design', 'art-design'],
        'architecture' => ['Architecture', 'art-architecture'],
        'video' => ['Film and video', 'art-video'],
        'art' => ['Art & illustration','art-design'],
        'photography' => ['Photography','art-video'],
        'audio' => ['Audio & voice','art-writing'],
        'digital' => ['Digital products','art-architecture'],
        'writing' => ['Writing', 'art-writing'],
    ];
@endphp
@if($disciplines->isNotEmpty())
    <div class="discipline-gallery" data-gallery aria-label="Browse creative disciplines">
        <div class="gallery-stage">
            @foreach($disciplines as $group)
                @php
                    $category = $group->first()->category;
                    [$name, $visual] = $visuals[$category] ?? [ucfirst($category), 'art-design'];
                @endphp
                <a class="discipline-card {{ $visual }}" href="{{ route('talent.index', ['category' => $category]) }}" data-gallery-card="{{ $name }}">
                    <div class="discipline-image" aria-hidden="true"></div>
                    <div class="discipline-body">
                        <div><h3>{{ $name }}</h3><p>{{ $group->pluck('name')->join(' / ') }}</p></div>
                        <span class="round-arrow" aria-hidden="true">&nearr;</span>
                    </div>
                </a>
            @endforeach
        </div>
        @if($disciplines->count() > 1)
            <div class="gallery-controls" hidden data-gallery-controls>
                <button type="button" class="round-arrow" data-gallery-step="-1" aria-label="Previous discipline">&larr;</button>
                <div class="gallery-dots">
                    @foreach($disciplines as $group)
                        <button type="button" data-gallery-go aria-label="Show {{ $visuals[$group->first()->category][0] ?? ucfirst($group->first()->category) }}"></button>
                    @endforeach
                </div>
                <button type="button" class="round-arrow" data-gallery-step="1" aria-label="Next discipline">&rarr;</button>
                <span class="visually-hidden" data-gallery-status aria-live="polite"></span>
            </div>
        @else
            <span class="visually-hidden" data-gallery-status aria-live="polite"></span>
        @endif
    </div>
@else
    <p class="panel empty-state">No disciplines are available yet.</p>
@endif
