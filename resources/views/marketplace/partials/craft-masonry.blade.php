@php
    $names = ['design'=>'Design', 'video'=>'Film & video', 'art'=>'Art & illustration', 'photography'=>'Photography',
        'architecture'=>'Architecture', 'writing'=>'Writing', 'digital'=>'Digital products', 'audio'=>'Audio & voice', 'phone'=>'Phone'];
    $groups = $services->groupBy('category')->sortBy(fn($items, $key) => array_search($key, array_keys($names), true) === false ? 99 : array_search($key, array_keys($names)));
@endphp
<div class="craft-wall">
    @foreach($groups as $category => $items)
        <a class="craft-print" href="{{ route('talent.index', ['category'=>$category]) }}" aria-label="{{ $names[$category] ?? ucfirst($category) }} — {{ $items->pluck('name')->join(', ') }}">
            <div class="print-art">
                <img src="/demo-media/craft-{{ match($category) { 'phone'=>'digital', 'digital'=>'other', default=>isset($names[$category]) ? $category : 'other' } }}.webp" alt="" loading="lazy">
                <h3>{{ $names[$category] ?? ucfirst($category) }}</h3>
            </div>
        </a>
    @endforeach
</div>
