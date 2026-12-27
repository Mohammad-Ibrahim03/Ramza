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
        // Beacons carry text only. Multipart requests share the file scanner queue.
        const data = new URLSearchParams();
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
        const status = document.querySelector('[data-analytics-status]');
        if (status) status.textContent = choice === 'yes' ? 'On in this browser' : choice === 'no' ? 'Off for this session' : 'Off until you choose';
        panel.hidden = choice === 'yes' || choice === 'no';
        if (choice === 'yes') return enable();
        id = undefined;
        observer?.disconnect();
        clearTimeout(impressionTimer);
        impressions.clear();
        try { sessionStorage.removeItem('sanaa-visit'); } catch {}
    }
    const review = panel.querySelector('[data-reconsider]');
    const decline = panel.querySelector('[data-choice=no]');
    const details = panel.querySelector('#cookie-details');
    const key = 'sanaa-analytics';
    // Older cached consent panels only have a single decision step.
    const canReview = Boolean(review && details && decline);
    function showReview(active) {
        if (!canReview) return;
        review.hidden = !active;
        details.hidden = active;
        decline.textContent = active ? 'Keep analytics off' : 'Essential only';
    }
    function restore() {
        let saved;
        try {
            if (localStorage.getItem(key) === 'yes') saved = 'yes';
            else if (sessionStorage.getItem(key) === 'no') saved = 'no';
        } catch {}
        showReview(false);
        apply(saved);
    }
    restore();
    addEventListener('pageshow', event => { if (event.persisted) restore(); });
    document.querySelectorAll('[data-cookie-settings]').forEach(settings => {
        settings.addEventListener('click', () => {
            settings.closest('[data-terms-dialog]')?.close();
            showReview(false);
            panel.hidden = false;
            panel.querySelector('button').focus();
        });
    });
    addEventListener('storage', event => {
        if (event.key === key || event.key === null) restore();
    });
    panel.addEventListener('click', (event) => {
        const choice = event.target.dataset.choice;
        if (!['yes','no'].includes(choice)) return;
        const reconsider = choice === 'no' && canReview && review.hidden;
        try {
            if (choice === 'yes') {
                sessionStorage.removeItem(key);
                localStorage.setItem(key, 'yes');
            } else {
                localStorage.removeItem(key);
                sessionStorage.setItem(key, 'no');
            }
        } catch { apply('no'); return; }
        apply(choice);
        if (reconsider) {
            showReview(true);
            panel.hidden = false;
            panel.querySelector('#cookie-heading')?.focus();
        }
    });
    document.addEventListener('submit', (event) => {
        if (event.target.dataset.analytics) send(event.target.dataset.analytics);
    });
    addEventListener('pagehide', () => {
        flushImpressions();
        send('page_leave', Math.min(Date.now() - startedAt, 86400000));
    });
})();
