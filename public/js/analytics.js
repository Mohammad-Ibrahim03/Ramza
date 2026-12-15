(() => {
    const panel = document.querySelector('#analytics-consent');
    const endpoint = document.currentScript.dataset.endpoint;
    const token = document.querySelector('meta[name="csrf-token"]').content;
    const startedAt = Date.now();
    let id;
    let impressionTimer;
    const impressions = new Set();

    function send(event, duration = '', profiles = []) {
        if (!id) return;
        const data = new FormData();
        Object.entries({_token: token, consent: 'yes', session_id: id, event, path: location.pathname})
            .forEach(([key, value]) => data.append(key, value));
        const work = document.querySelector('.portfolio-detail[data-work-id]');
        if (event === 'page_view' && work) data.append('work_id', work.dataset.workId);
        if (duration !== '') data.append('duration_ms', duration);
        for (const profile of profiles) data.append('profiles[]', profile);
        navigator.sendBeacon(endpoint, data);
    }

    function flushImpressions() {
        clearTimeout(impressionTimer);
        if (!impressions.size) return;
        send('profile_impression', '', Array.from(impressions));
        impressions.clear();
    }

    function enable() {
        id = sessionStorage.getItem('sanaa-visit') || crypto.randomUUID();
        sessionStorage.setItem('sanaa-visit', id);
        send('page_view');
        if (!('IntersectionObserver' in window)) return;
        const observer = new IntersectionObserver((entries) => {
            for (const entry of entries) {
                if (entry.intersectionRatio < .5) continue;
                impressions.add(entry.target.dataset.profileImpression);
                observer.unobserve(entry.target);
                if (impressions.size === 12) flushImpressions();
                else {
                    clearTimeout(impressionTimer);
                    impressionTimer = setTimeout(flushImpressions, 500);
                }
            }
        }, { threshold: .5 });
        document.querySelectorAll('[data-profile-impression]').forEach((card) => observer.observe(card));
    }

    if (!globalThis.crypto?.randomUUID || !navigator.sendBeacon) return;
    const choice = localStorage.getItem('sanaa-analytics');
    panel.hidden = Boolean(choice);
    if (choice === 'yes') enable();
    panel.addEventListener('click', (event) => {
        const choice = event.target.dataset.choice;
        if (!choice) return;
        localStorage.setItem('sanaa-analytics', choice);
        panel.hidden = true;
        if (choice === 'yes') enable();
    });
    document.addEventListener('submit', (event) => {
        if (event.target.dataset.analytics) send(event.target.dataset.analytics);
    });
    addEventListener('pagehide', () => {
        flushImpressions();
        send('page_leave', Math.min(Date.now() - startedAt, 86400000));
    });
})();
