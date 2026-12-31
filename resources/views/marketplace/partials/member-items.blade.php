@foreach($items as $item)
    @if($list === 'work')
        <a class="commission text-link" href="{{ \App\Support\ProfileUrl::to([$item->freelancer_id,'section'=>'portfolio','work'=>$item->id]) }}">
            @php($image = $item->media_kind === 'image' ? ($item->storage_path ? route('portfolio.media', $item) : $item->media_url) : $item->cover_url)
            @if($image)<img loading="lazy" @if($variants = \App\Support\ResponsiveImage::srcset($item->coverPreview($image), [360,720])) srcset="{{ $variants }}" sizes="(max-width: 600px) 48vw, 260px" @endif decoding="async" src="{{ $item->coverPreview($image) }}" alt="">@endif
            <strong>{{ $item->title }} ↗</strong><small>{{ $item->artist_name }}</small>
        </a>
    @else
        <article class="buyer-row">
            <div class="buyer-pair"><a class="text-link" href="{{ \App\Support\ProfileUrl::to($item->author) }}">{{ $item->full_name }}</a><strong>★ {{ $item->rating }} / 5</strong></div>
            @if($item->comment)<p class="message">{{ $item->comment }}</p>@endif
            <small>{{ $item->created_at->format('M Y') }}</small>
        </article>
    @endif
@endforeach
