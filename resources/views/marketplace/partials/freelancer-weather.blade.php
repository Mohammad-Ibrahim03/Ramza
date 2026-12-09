@php($ammanPreview = app()->isLocal() && auth()->id() === config('services.weather.amman_preview_user'))
<aside class="panel studio-weather" aria-labelledby="studio-weather-title" @if($ammanPreview) data-amman-weather @else data-studio-weather @endif>
    <div class="studio-weather-reading">
        <span class="studio-weather-icon" data-weather-icon aria-hidden="true">☁</span>
        <div>
            <h2 id="studio-weather-title">Local weather</h2>
            <p data-weather-reading role="status">{{ $ammanPreview ? 'Amman weather preview' : 'Show current conditions near you.' }}</p>
            <small class="studio-weather-updated" data-weather-updated hidden>Last updated <time></time></small>
        </div>
    </div>
    <button type="button" class="btn btn-outline-primary" data-weather-load
        aria-label="{{ $ammanPreview ? 'Refresh Amman weather' : 'Use my location' }}"
        title="{{ $ammanPreview ? 'Refresh Amman weather' : 'Use my location' }}" hidden>
        <span data-weather-location @if($ammanPreview) hidden @endif>Use my location</span>
        <span data-weather-refresh @unless($ammanPreview) hidden @endunless>
            @include('layouts.partials.icon', ['icon' => 'refresh'])
        </span>
    </button>
</aside>
<script src="{{ asset($ammanPreview ? 'js/amman-weather.js' : 'js/workspace-weather.js') }}?v=weather-credit-footer" defer></script>
