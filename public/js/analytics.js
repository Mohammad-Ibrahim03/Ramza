(() => {
    const panel = document.querySelector('#analytics-consent');
    const endpoint = document.currentScript.dataset.endpoint;
    const token = document.querySelector('meta[name="csrf-token"]').content;
    const startedAt = Date.now();
    let id;
    let impressionTimer;
    let observer;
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
        if (id || !globalThis.crypto?.randomUUID || !navigator.sendBeacon) return;
        try {
            id = sessionStorage.getItem('sanaa-visit') || crypto.randomUUID();
            sessionStorage.setItem('sanaa-visit', id);
        } catch { id = undefined; return; }
        send('page_view');
        if (!('IntersectionObserver' in window)) return;
        observer = new IntersectionObserver((entries) => {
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

    function apply(choice) {
        panel.hidden = choice === 'yes' || choice === 'no';
        if (choice === 'yes') return enable();
        id = undefined;
        observer?.disconnect();
        clearTimeout(impressionTimer);
        impressions.clear();
        try { sessionStorage.removeItem('sanaa-visit'); } catch {}
    }
    let saved;
    try { saved = localStorage.getItem('sanaa-analytics'); } catch {}
    apply(saved);
    const settings = document.querySelector('[data-cookie-settings]');
    settings?.addEventListener('click', () => {
        panel.hidden = false;
        panel.querySelector('button').focus();
    });
    addEventListener('storage', event => {
        if (event.key === 'sanaa-analytics' || event.key === null) apply(event.newValue);
    });
    panel.addEventListener('click', (event) => {
        const choice = event.target.dataset.choice;
        if (!['yes','no'].includes(choice)) return;
        try { localStorage.setItem('sanaa-analytics', choice); } catch { apply('no'); return; }
        apply(choice);
    });
    document.addEventListener('submit', (event) => {
        if (event.target.dataset.analytics) send(event.target.dataset.analytics);
    });
    addEventListener('pagehide', () => {
        flushImpressions();
        send('page_leave', Math.min(Date.now() - startedAt, 86400000));
    });
})();
