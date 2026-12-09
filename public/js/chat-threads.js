(() => {
    const list = document.querySelector('[data-thread-list]');
    if (!list) return;

    const form = list.querySelector('.chat-thread-search');
    const input = form.elements.thread_search;
    const results = list.querySelector('[data-thread-results]');
    const status = list.querySelector('[data-thread-status]');
    let request;
    let searchTimer;

    const observer = 'IntersectionObserver' in window
        ? new IntersectionObserver(([entry]) => {
            if (entry.isIntersecting && !request && !searchTimer) load(entry.target.href, true);
        }, { rootMargin: '0px 0px 72px' })
        : null;

    function observeNext() {
        observer?.disconnect();
        const next = results.querySelector('[data-thread-next]');
        if (next) observer?.observe(next);
    }

    async function load(url, append) {
        observer?.disconnect();
        request?.abort();
        const pending = new AbortController();
        request = pending;
        status.hidden = true;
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

            if (append) {
                const seen = new Set(Array.from(results.querySelectorAll('[data-chat-thread]'), row => row.dataset.chatThread));
                results.querySelector('.chat-load-control')?.remove();
                for (const row of incoming.querySelectorAll('[data-chat-thread]')) {
                    if (!seen.has(row.dataset.chatThread)) results.append(row);
                }
                const control = incoming.querySelector('.chat-load-control');
                if (control) results.append(control);
            } else {
                results.replaceChildren(...incoming.children);
                list.scrollTop = 0;
                const address = new URL(location.href);
                address.searchParams.delete('threads');
                if (!list.closest('.chat-shell').querySelector('.chat-room')) address.searchParams.delete('page');
                address.searchParams.delete('thread_search');
                const term = new URL(url).searchParams.get('thread_search');
                if (term) address.searchParams.set('thread_search', term);
                history.replaceState(history.state, '', address);
            }
            document.dispatchEvent(new CustomEvent('ramza:localize-times', {detail: results}));
            observeNext();
        } catch {
            if (!pending.signal.aborted) {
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
        if (event.isComposing) return;
        clearTimeout(searchTimer);
        observer?.disconnect();
        request?.abort();
        searchTimer = setTimeout(search, 350);
    });
    results.addEventListener('click', event => {
        const next = event.target.closest('[data-thread-next]');
        if (!next || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        event.preventDefault();
        if (!request && !searchTimer) load(next.href, true);
    });
    observeNext();
})();
