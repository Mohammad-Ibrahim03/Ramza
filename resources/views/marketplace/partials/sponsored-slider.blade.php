@if($ads->isNotEmpty())
    <section class="landing-section container sponsored-section" aria-labelledby="sponsored-heading" data-sponsored-slider data-scroll-reveal>
        <div class="section-head">
            <div><h2 id="sponsored-heading">Courses and workshops</h2></div>
            <div class="actions" data-sponsored-controls hidden>
                <button class="btn btn-outline-primary" type="button" data-sponsored-step="-1" aria-label="Previous ad">&larr;</button>
                <button class="btn btn-outline-primary" type="button" data-sponsored-step="1" aria-label="Next ad">&rarr;</button>
            </div>
        </div>
        <ul class="sponsored-track" aria-label="Sponsored listings" tabindex="0">
            @foreach($ads as $ad)
                <li class="sponsored-card" data-ad-impression="{{ route('ads.impression', $ad) }}">
                    <a class="panel sponsored-card-link" href="{{ route('ads.visit', $ad) }}" target="_blank" rel="sponsored noopener noreferrer">
                    @if($ad->image_path)
                        <span class="sponsored-image" data-sponsor-src="{{ route('ads.image', $ad) }}" hidden></span>
                        <noscript><img class="sponsored-image" src="{{ route('ads.image', $ad) }}" alt="" loading="lazy"></noscript>
                    @endif
                    <div class="section-head"><span class="pill">Sponsored</span><span>{{ $ad->category }}</span></div>
                    <h3>{{ $ad->title }}</h3><p>{{ $ad->sponsor_name }}</p>
                    <span class="sponsored-cta">View details <span aria-hidden="true">&nearr;</span></span>
                    </a>
                </li>
            @endforeach
        </ul>
    </section>
@endif
