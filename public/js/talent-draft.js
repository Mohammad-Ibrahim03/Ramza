// Keep the request in this tab. Only an opaque reference travels to the profile.
(() => {
    const scope = document.body.dataset.scrollScope;
    if (!scope || scope === 'guest') return;
    const prefix = 'ramza:request:' + scope + ':';
    const pending = prefix + 'pending';
    const url = new URL(location.href);
    const search = document.getElementById('talent-search');
    const profile = document.querySelector('[data-talent-id]');
    const composer = document.querySelector('[data-chat-send]');
    const read = key => {
        const entry = JSON.parse(sessionStorage.getItem(key) || 'null');
        return entry?.expires > Date.now() ? entry : null;
    };
    try {
        for (const key of Object.keys(sessionStorage)) {
            if (key.startsWith('ramza:request:') && !read(key)) sessionStorage.removeItem(key);
        }
        if (search) {
            const request = new URLSearchParams(location.search);
            const text = request.get('description')?.trim();
            const category = request.get('category')?.trim();
            const days = Number(request.get('deadline_days'));
            if (!text && !category && !days) return;
            const lines = [text];
            if (category) lines.push('Category: ' + category);
            if (days && !new RegExp('\\b' + days + '\\s*days?\\b', 'i').test(text || '')) {
                lines.push('Timeline: ' + days + (days === 1 ? ' day' : ' days'));
            }
            const id = crypto.randomUUID();
            sessionStorage.setItem(prefix + id, JSON.stringify({
                body: lines.filter(Boolean).join('\n'), expires: Date.now() + 30 * 60_000
            }));
            for (const link of document.querySelectorAll('.directory-results [data-profile-impression] a[href]')) {
                const target = new URL(link.href);
                if (target.origin !== location.origin || !target.pathname.startsWith(url.pathname + '/')) continue;
                target.searchParams.set('request_ref', id);
                link.href = target.href;
            }
        } else if (profile) {
            const ref = url.searchParams.get('request_ref');
            if (!ref || !/^[a-f0-9-]{36}$/i.test(ref)) return;
            const draft = read(prefix + ref);
            if (!draft) return;
            for (const link of profile.querySelectorAll('a[href]')) {
                const target = new URL(link.href);
                if (target.origin !== url.origin || target.pathname !== url.pathname) continue;
                target.searchParams.set('request_ref', ref);
                link.href = target.href;
            }
            profile.addEventListener('submit', event => {
                if (!event.target.matches('[data-start-chat]') || event.defaultPrevented) return;
                sessionStorage.setItem(pending, JSON.stringify({
                    peer: profile.dataset.talentId, body: draft.body,
                    expires: Math.min(draft.expires, Date.now() + 60_000)
                }));
            });
        } else if (composer) {
            const draft = read(pending);
            sessionStorage.removeItem(pending);
            const field = composer.elements.body;
            if (!draft || draft.peer !== composer.dataset.chatPeer || field.value) return;
            field.value = draft.body;
            if (composer.elements.scope) composer.elements.scope.value = 'new';
            field.dispatchEvent(new Event('input', {bubbles:true}));
            const size = () => {
                field.rows = Math.min(5, field.value.split('\n').reduce((n, line) => n + Math.max(1, Math.ceil(line.length / 65)), 0));
            };
            size();
            field.addEventListener('input', size);
        }
    } catch {
        // Storage may be disabled. Opening a chat must still work normally.
    }
})();
