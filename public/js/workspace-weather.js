(() => {
    const card = document.querySelector('[data-studio-weather]');
    if (!card) return;
    const button = card.querySelector('[data-weather-load]');
    const icon = card.querySelector('[data-weather-icon]');
    const reading = card.querySelector('[data-weather-reading]');
    const source = document.querySelector('[data-weather-source]');
    const updated = card.querySelector('[data-weather-updated]');
    const updatedTime = updated.querySelector('time');
    if (!navigator.geolocation) {
        reading.textContent = 'Location is unavailable in this browser.';
        return;
    }
    button.hidden = false;

    function condition(code, isDay) {
        if (code === 0) return isDay ? ['☀', 'Clear sky'] : ['☾', 'Clear night'];
        if (code < 3) return ['⛅', 'Partly cloudy'];
        if (code === 3) return ['☁', 'Overcast'];
        if (code === 45 || code === 48) return ['≋', 'Fog'];
        if (code >= 95) return ['⛈', 'Thunderstorms'];
        if ((code >= 71 && code <= 77) || code === 85 || code === 86) return ['❄', 'Snow'];
        return ['☔', code < 60 ? 'Drizzle' : 'Rain'];
    }

    button.addEventListener('click', () => {
        button.disabled = true;
        reading.textContent = 'Getting local conditions…';
        navigator.geolocation.getCurrentPosition(async ({ coords }) => {
            try {
                const params = new URLSearchParams({
                    latitude: coords.latitude.toFixed(1),
                    longitude: coords.longitude.toFixed(1),
                    current: 'temperature_2m,weather_code,is_day',
                    temperature_unit: 'celsius',
                });
                const response = await fetch('https://api.open-meteo.com/v1/forecast?' + params, {
                    signal: AbortSignal.timeout(6500),
                    referrerPolicy: 'no-referrer',
                });
                if (!response.ok) throw Error('Weather unavailable');
                const { current } = await response.json();
                if (!Number.isFinite(current?.temperature_2m) || !Number.isInteger(current.weather_code)) throw Error('Invalid weather');
                const [symbol, description] = condition(current.weather_code, current.is_day === 1);
                icon.textContent = symbol;
                reading.textContent = Math.round(current.temperature_2m) + ' °C · ' + description;
                const now = new Date();
                updatedTime.dateTime = now.toISOString();
                updatedTime.textContent = now.toLocaleTimeString(undefined, { hour: 'numeric', minute: '2-digit' });
                updated.hidden = false;
                button.querySelector('[data-weather-location]').hidden = true;
                button.querySelector('[data-weather-refresh]').hidden = false;
                button.setAttribute('aria-label', 'Refresh weather');
                button.title = 'Refresh weather';
                source.hidden = false;
            } catch {
                source.hidden = true;
                reading.textContent = 'Weather is temporarily unavailable.';
            } finally {
                button.disabled = false;
            }
        }, (error) => {
            source.hidden = true;
            reading.textContent = error.code === 1 ? 'Allow location access to show the weather.' : 'Could not find your location.';
            button.disabled = false;
        }, { enableHighAccuracy: false, timeout: 6500, maximumAge: 300000 });
    });
})();
