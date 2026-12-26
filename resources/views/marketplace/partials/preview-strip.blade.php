<div class="craft-ticker">
    <div class="craft-track">
        @foreach([false,true] as $repeat)
            <div @if($repeat) aria-hidden="true" @endif>
                @foreach($services->unique('category')->take(8) as $service)
                    <a href="{{ route('talent.index',['category'=>$service->category]) }}" @if($repeat) tabindex="-1" @endif>
                        <span aria-hidden="true">✳</span> {{ $rankedGroups !== null ? (['video'=>'Film & video','audio'=>'Audio & voice','art'=>'Art & illustration','digital'=>'Digital products'][$service->category] ?? $service->category) : $service->category }}
                    </a>
                @endforeach
            </div>
        @endforeach
    </div>
    <button type="button" aria-label="Pause animation" aria-pressed="false" data-pause-story>Ⅱ</button>
</div>
