<section class="landing-section container" id="collaboration" data-brief="{{ $demo['description'] }}" data-days="{{ $demo['deadline_days'] }}">
    <div class="section-head"><div><p class="eyebrow">The collaboration</p><h2>Find the right creative.</h2></div>
    </div>
    <div class="walkthrough">
    <div class="talent-directory talent-brief-content">
        <div class="panel directory-filters" inert>
            @include('marketplace.partials.search', ['reviewBrief'=>true, 'compact'=>false, 'categories'=>$services->pluck('category')->unique()])
            <svg class="demo-pointer" viewBox="0 0 28 32" aria-hidden="true"><path fill="#201332" stroke="white" stroke-width="2" d="M2 2L25 17L15 18L10 28Z"/></svg>
        </div>
    </div>
    <ol class="search-steps">
        <li><strong>Describe your project</strong><span>Tell us what you need.</span></li>
        <li><strong>Set your timeline</strong><span>Enter the number of days.</span></li>
        <li><strong>Find talent</strong><span>Search for matching freelancers.</span></li>
        <li><strong>Compare matches</strong><span>Check the top three portfolios.</span></li>
    </ol>
        <div class="matches">
            @foreach($talent as $person)
                <a href="{{ App\Support\ProfileUrl::to($person->user_id) }}">
                    @if($person->avatar)<img loading="lazy" decoding="async" fetchpriority="low" @if($variants = \App\Support\ResponsiveImage::srcset($person->avatar, [96,192,360])) srcset="{{ $variants }}" sizes="144px" @endif src="{{ $person->avatar }}" alt="">@endif
                    <strong>{{ $person->full_name }}</strong>
                    <b>{{ $person->matchPercent }}% match</b>
                </a>
            @endforeach
        </div>
    </div>
</section>
