(() => {
    // Native history covers normal pages. Retain the offset for late-rendered lists
    // and for explicit Back links that create a new history entry.
    const scope = document.body.dataset.scrollScope;
    const key = 'ramza.return.' + scope;
    const rail = document.querySelector('[data-sidebar-rail] > :is(.admin-rail-menu,.freelancer-rail-menu)');
    const railKey = key + '.' + rail?.classList[0];
    const chat = document.querySelector('[data-thread-list]');
    const previous = document.referrer && new URL(document.referrer);
    const returning = performance.getEntriesByType('navigation')[0]?.type === 'back_forward';
    const read = name => {
        try { return JSON.parse(sessionStorage.getItem(name)); } catch { return null; }
    };
    const write = (name, data) => {
        try { sessionStorage.setItem(name, JSON.stringify(data)); } catch { /* Browser defaults remain available. */ }
    };
    if (rail) rail.scrollTop = Number(read(railKey)) || 0;
    window.addEventListener('pagehide', () => {
        if (rail) write(railKey, rail.scrollTop);
        if (!chat) {
            try { history.replaceState({...history.state, ramzaY: scrollY}, ''); } catch { /* Native restoration. */ }
        }
    });
    if (chat) return;

    const entry = read(key);
    const direct = previous && previous.origin === location.origin && entry?.from === previous.pathname
        && entry.to === location.pathname;
    if (direct && !returning) {
        for (const back of document.querySelectorAll('a.page-back, .workspace-breadcrumb a')) {
            const url = new URL(back.href);
            if (url.origin !== location.origin || url.pathname !== previous.pathname || url.hash) continue;
            if (url.pathname === location.pathname && !previous.searchParams.has('section')) continue;
            back.href = previous.href;
            back.dataset.restoreTop = entry.y;
        }
    }

    document.addEventListener('click', event => {
        const link = event.target.closest('a[href]');
        if (!link || event.defaultPrevented || event.button || event.ctrlKey || event.shiftKey ||
            event.metaKey || event.altKey || link.target === '_blank' || link.origin !== location.origin ||
            link.hasAttribute('download') || link.hash) return;
        write(key, {from: location.pathname, to: link.pathname, y: scrollY, restore: link.dataset.restoreTop});
    });

    const top = Number(returning ? history.state?.ramzaY : direct ? entry.restore : undefined);
    if (!Number.isFinite(top) || top <= 0 || location.hash) return;
    let interrupted = false;
    const stop = () => { interrupted = true; };
    for (const type of ['wheel', 'touchstart', 'keydown', 'pointerdown']) {
        window.addEventListener(type, stop, {once:true, passive:true});
    }
    const restore = () => {
        if (!interrupted) window.scrollTo({top, behavior:'instant'});
    };
    if (document.querySelector('[data-workspace-loading]')) {
        document.addEventListener('ramza:workspace-loaded', restore, {once:true});
    } else {
        restore();
    }
    window.addEventListener('pageshow', event => { if (!event.persisted) restore(); }, {once:true});
})();
