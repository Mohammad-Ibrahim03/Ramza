(() => {
    const card = document.querySelector('[data-amman-weather]');
    if (!card) return;

    const reading = card.querySelector('[data-weather-reading]');
    const icon = card.querySelector('[data-weather-icon]');
    const button = card.querySelector('[data-weather-load]');
    const source = document.querySelector('[data-weather-source]');
    const updated = card.querySelector('[data-weather-updated]');
    const updatedTime = updated.querySelector('time');
    const ammanForecast = 'https://api.open-meteo.com/v1/forecast?latitude=31.95&longitude=35.91&current=temperature_2m,weather_code,is_day&temperature_unit=celsius';

    function condition(code, isDay) {
        if (code === 0) return isDay ? ['☀', 'Clear sky'] : ['☾', 'Clear night'];
        if (code <= 2) return ['⛅', 'Partly cloudy'];
        if (code === 3) return ['☁', 'Overcast'];
        if (code === 45 || code === 48) return ['≋', 'Fog'];
        if (code >= 95) return ['⛈', 'Thunderstorms'];
        if ((code >= 71 && code <= 77) || code === 85 || code === 86) return ['❄', 'Snow'];
        return ['☔', code < 60 ? 'Drizzle' : 'Rain'];
    }

    async function loadAmman() {
        button.disabled = true;
        reading.textContent = 'Loading Amman weather…';

        try {
            const response = await fetch(ammanForecast, {signal: AbortSignal.timeout(6500), referrerPolicy: 'no-referrer'});
            if (!response.ok) throw new Error();
            const {current} = await response.json();
            if (!Number.isFinite(current?.temperature_2m) || !Number.isInteger(current.weather_code)) throw new Error();
            const [symbol, description] = condition(current.weather_code, current.is_day === 1);
            icon.textContent = symbol;
            reading.textContent = 'Amman · ' + Math.round(current.temperature_2m) + ' °C · ' + description;
            const now = new Date();
            updatedTime.dateTime = now.toISOString();
            updatedTime.textContent = now.toLocaleTimeString(undefined, { hour: 'numeric', minute: '2-digit' });
            updated.hidden = false;
            source.hidden = false;
        } catch {
            icon.textContent = '⛅';
            reading.textContent = 'Amman demo · 18 °C · Partly cloudy (sample, live data unavailable)';
            source.hidden = true;
            updated.hidden = true;
        } finally {
            button.disabled = false;
        }
    }

    button.hidden = false;
    button.addEventListener('click', loadAmman);
    loadAmman();
})();
