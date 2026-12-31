(() => {
    const list = document.querySelector('[data-thread-list]');
    if (!list) return;

    const shell = list.closest('.chat-shell');
    const header = document.querySelector('.landing-header, .freelancer-topbar');
    const transcript = shell.querySelector('[data-chat-transcript]');
    function fitChat() {
        const sticky = header && ['sticky', 'fixed'].includes(getComputedStyle(header).position);
        const offset = sticky ? header.offsetHeight : Math.max(0, shell.getBoundingClientRect().top + scrollY);
        const atEnd = transcript && transcript.scrollHeight - transcript.clientHeight - transcript.scrollTop < 4;
        shell.style.setProperty('--chat-offset', offset + 'px');
        if (atEnd) transcript.scrollTop = transcript.scrollHeight;
        return offset;
    }
    const offset = fitChat();
    if (!location.hash && !scrollY && !shell.parentElement.querySelector('[role="alert"], .alert')
        && performance.getEntriesByType('navigation')[0]?.type !== 'back_forward') {
        const room = document.documentElement.clientHeight - offset;
        const gap = Math.max(0, (room - shell.offsetHeight) / 2);
        window.scrollTo({top: Math.max(0, shell.getBoundingClientRect().top - offset - gap), behavior: 'instant'});
    }
    if (header && window.ResizeObserver) new ResizeObserver(fitChat).observe(header);
    window.addEventListener('resize', fitChat);

    const form = list.querySelector('.chat-thread-search');
    const input = form.elements.thread_search;
    const results = list.querySelector('[data-thread-results]');
    const status = list.querySelector('[data-thread-status]');
    const seen = new Set();
    function rememberRows() {
        seen.clear();
        results.querySelectorAll('[data-chat-thread]').forEach(row => seen.add(row.dataset.chatThread));
    }
    rememberRows();
    let request;
    let searchTimer;
    let restoring = false;
    let pagesLoaded = 1;
    let movedInRoom = false;
    const insideRoom = !!shell.querySelector('.chat-room');
    const positionKey = () => 'ramza.inbox.' + document.body.dataset.scrollScope + '.' + results.dataset.listKey;
    const roomLink = shell.querySelector('.chat-return');

    function syncReturnLink() {
        if (!roomLink) return;
        const url = new URL(roomLink.href);
        const term = new URL(location.href).searchParams.get('thread_search');
        if (term) url.searchParams.set('thread_search', term);
        else url.searchParams.delete('thread_search');
        roomLink.href = url;
    }

    function rememberPosition() {
        // The narrower sidebar has different row heights. Do not overwrite the
        // full inbox position just because the user read a conversation.
        if (insideRoom && !movedInRoom) return;
        if (!list.clientHeight || restoring || searchTimer || results.hasAttribute('data-previewing')) return;
        const edge = list.getBoundingClientRect().top;
        const row = Array.from(results.querySelectorAll('[data-chat-thread]'))
            .find(item => item.getBoundingClientRect().bottom > edge);
        const position = {
            top: list.scrollTop, id: row?.dataset.chatThread,
            delta: row ? row.getBoundingClientRect().top - edge : 0,
            pages: pagesLoaded, filtered: !!new URL(location.href).searchParams.get('thread_search')
        };
        try {
            sessionStorage.setItem(positionKey(), JSON.stringify(position));
            history.replaceState({...history.state, inbox: position}, '');
        } catch { /* Storage can be disabled. */ }
    }
    window.addEventListener('pagehide', rememberPosition);
    for (const type of ['wheel', 'touchstart', 'pointerdown', 'keydown']) {
        list.addEventListener(type, () => {
            if (type !== 'pointerdown') movedInRoom = true;
            if (restoring) {
                restoring = false;
                observeNext(results.querySelector('[data-thread-next]'));
            }
        }, {passive: true});
    }


    const observer = 'IntersectionObserver' in window
        ? new IntersectionObserver(entries => {
            if (!restoring && entries.some(entry => entry.isIntersecting && results.contains(entry.target)) && results.querySelector('[data-thread-next]') && !request && !searchTimer) load(results.querySelector('[data-thread-next]').href, true);
        }, { rootMargin: navigator.connection?.saveData ? '0px' : '0px 0px 240px' })
        : null;

    function observeNext(first = results.querySelector("[data-chat-thread]")) {
        observer?.disconnect();
        observer?.takeRecords();
        const next = results.querySelector('[data-thread-next]');
        if (!next) return;
        observer?.observe(navigator.connection?.saveData ? next : first ?? next);
        // A restored list can start below the usual prefetch trigger.
        if (first && first !== next) observer?.observe(next);
    }

    async function load(url, append) {
        observer?.disconnect();
        request?.abort();
        const pending = new AbortController();
        request = pending;
        if (append) status.hidden = true;
        else previewSearch(results, input.value, status);
        results.setAttribute('aria-busy', 'true');

        try {
            const response = await fetch(url, {
                headers: {'X-Ramza-Chat': 'threads'},
                signal: pending.signal,
                cache: 'no-store',
            });
            if (!response.ok || response.headers.get('X-Ramza-Chat') !== 'threads') throw new Error();
            const parsed = new DOMParser().parseFromString(await response.text(), 'text/html');
            if (pending.signal.aborted) return;
            const incoming = parsed.querySelector('[data-thread-results]');
            if (!incoming) throw new Error();

            let firstNew = null;
            if (append) {
                results.querySelector('.chat-load-control')?.remove();
                for (const row of incoming.querySelectorAll('[data-chat-thread]')) {
                    if (seen.has(row.dataset.chatThread)) continue;
                    seen.add(row.dataset.chatThread);
                    firstNew ??= row;
                    results.append(row.closest('[data-contact]') || row);
                }
                pagesLoaded++;
                const control = incoming.querySelector('.chat-load-control');
                if (control) results.append(control);
            } else {
                status.hidden = true;
                results.removeAttribute('data-previewing');
                results.dataset.listKey = incoming.dataset.listKey;
                results.replaceChildren(...incoming.children);
                rememberRows();
                pagesLoaded = 1;
                list.scrollTop = 0;
                const address = new URL(location.href);
                address.searchParams.delete('threads');
                if (!list.closest('.chat-shell').querySelector('.chat-room')) address.searchParams.delete('page');
                address.searchParams.delete('thread_search');
                const term = new URL(url).searchParams.get('thread_search');
                if (term) address.searchParams.set('thread_search', term);
                history.replaceState({...history.state, inbox: null}, '', address);
                syncReturnLink();
            }
            document.dispatchEvent(new CustomEvent('ramza:localize-times', {detail: results}));
            if (!restoring) observeNext(append ? firstNew : undefined);
            return true;
        } catch {
            if (!pending.signal.aborted) {
                previewSearch(results, '', status);
                status.textContent = append ? 'Could not load more conversations. Try the link again.' : 'Could not search. Try again.';
                status.hidden = false;
            }
        } finally {
            if (request === pending) {
                request = null;
                results.removeAttribute('aria-busy');
            }
        }
    }

    function search() {
        clearTimeout(searchTimer);
        searchTimer = null;
        const url = new URL(form.action);
        const term = input.value.trim();
        if (term) url.searchParams.set('thread_search', term);
        load(url.href, false);
    }

    form.addEventListener('submit', event => {
        event.preventDefault();
        search();
    });
    input.addEventListener('input', event => {
        restoring = false;
        clearTimeout(searchTimer);
        searchTimer = null;
        observer?.disconnect();
        request?.abort();
        previewSearch(results, input.value, status);
        if (!event.isComposing) searchTimer = setTimeout(search, 400);
    });
    results.addEventListener('click', event => {
        const next = event.target.closest('[data-thread-next]');
        if (!next || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        event.preventDefault();
        if (!request && !searchTimer) load(next.href, true);
    });
    async function restorePosition() {
        let saved;
        const returning = performance.getEntriesByType('navigation')[0]?.type === 'back_forward';
        try {
            saved = (returning && history.state?.inbox) || JSON.parse(sessionStorage.getItem(positionKey()));
        } catch { /* Continue from the first page. */ }
        if (!list.clientHeight || !saved?.top || saved.filtered !== Boolean(input.value)) {
            observeNext();
            return;
        }
        restoring = true;
        // Restore only enough batches to reach the saved anchor, then resume normal prefetch.
        const find = () => results.querySelector('[data-chat-thread="' + CSS.escape(String(saved.id)) + '"]');
        while (restoring && pagesLoaded < saved.pages &&
            (!find() || list.scrollHeight < saved.top + list.clientHeight)) {
            const next = results.querySelector('[data-thread-next]');
            if (!next || !await load(next.href, true)) break;
        }
        if (!restoring) return;
        const anchor = find();
        list.scrollTop = anchor ? list.scrollTop + anchor.getBoundingClientRect().top
            - list.getBoundingClientRect().top - saved.delta : saved.top;
        restoring = false;
        const rows = results.querySelectorAll('[data-chat-thread]');
        observeNext(rows[Math.max(0, rows.length - 20)]);
    }
    syncReturnLink();
    restorePosition();
})();
