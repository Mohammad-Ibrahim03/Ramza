(() => {
    const deviceZone = Intl.DateTimeFormat().resolvedOptions().timeZone;
    const timeZone = document.documentElement.dataset.timezone || deviceZone;
    if (deviceZone) {
        const cookie = 'ramza_timezone=' + encodeURIComponent(deviceZone);
        if (!document.cookie.split('; ').includes(cookie)) {
            document.cookie = cookie + '; Path=/; Max-Age=31536000; SameSite=Lax' + (location.protocol === 'https:' ? '; Secure' : '');
        }
    }
    const formatters = {
        datetime: new Intl.DateTimeFormat(undefined, {
            year: 'numeric', month: 'short', day: 'numeric', hour: 'numeric', minute: '2-digit', timeZone,
        }),
        time: new Intl.DateTimeFormat(undefined, { hour: 'numeric', minute: '2-digit', timeZone }),
        date: new Intl.DateTimeFormat(undefined, { year: 'numeric', month: 'short', day: 'numeric', timeZone }),
        'short-date': new Intl.DateTimeFormat(undefined, { month: 'short', day: 'numeric', timeZone }),
        day: new Intl.DateTimeFormat(undefined, { weekday: 'long', year: 'numeric', month: 'short', day: 'numeric', timeZone }),
    };

    function localize(root) {
        for (const time of root.querySelectorAll('time[data-local-time]')) {
            const date = new Date(time.dateTime);
            if (!Number.isNaN(date.valueOf())) {
                time.textContent = (formatters[time.dataset.localTime] ?? formatters.datetime).format(date);
                time.title = formatters.datetime.format(date);
            }
        }
    }

    function groupChatDays(transcript) {
        const bubbles = transcript.querySelectorAll('.chat-bubble');
        if (!bubbles.length) return;
        transcript.querySelectorAll('.chat-day:has(time)').forEach((divider) => divider.remove());
        let previousDay;
        for (const bubble of bubbles) {
            const date = new Date(bubble.querySelector('time').dateTime);
            if (Number.isNaN(date.valueOf())) continue;
            const day = formatters.day.format(date);
            if (day === previousDay) continue;
            previousDay = day;
            const divider = document.createElement('div');
            divider.className = 'chat-day';
            const label = document.createElement('time');
            label.dateTime = date.toISOString();
            label.textContent = formatters.day.format(date);
            divider.append(label);
            bubble.before(divider);
        }
    }

    localize(document);
    document.addEventListener('ramza:localize-times', (event) => localize(event.detail));
    const transcript = document.querySelector('[data-chat-transcript]');
    if (transcript) {
        groupChatDays(transcript);
        transcript.addEventListener('chat:message-added', () => {
            localize(transcript);
            groupChatDays(transcript);
        });
    }
})();
