<aside class="panel studio-weather" aria-labelledby="studio-weather-title" data-studio-weather>
    <div class="studio-weather-reading">
        <span class="studio-weather-icon" data-weather-icon aria-hidden="true">☁</span>
        <div>
            <h2 id="studio-weather-title">Local weather</h2>
            <p data-weather-reading role="status">Show current conditions near you.</p>
        </div>
    </div>
    <button type="button" class="btn btn-outline-primary" data-weather-load hidden>Use my location</button>
    <a class="studio-weather-source" href="https://open-meteo.com/" rel="noreferrer" data-weather-source hidden>Open-Meteo</a>
</aside>
<script src="{{ asset('js/workspace-weather.js') }}" defer></script>
