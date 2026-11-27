(() => {
    const endpoint = document.currentScript.dataset.inboxUrl;
    let timer;
    let refreshing = false;
    const previousLists = new WeakMap();

    function badge(element, count) {
        element.textContent = count > 99 ? '99+' : count;
        element.hidden = count === 0;
    }

    async function refresh() {
        clearTimeout(timer);
        if (document.hidden || refreshing) return;
        refreshing = true;
        let stopped = false;
        try {
            const response = await fetch(endpoint, { headers: { Accept: 'application/json' }, cache: 'no-store' });
            stopped = response.status === 401 || response.status === 403;
            if (response.ok) {
                const data = await response.json();
                document.querySelectorAll('[data-notification-menu]').forEach((menu) => {
                    badge(menu.querySelector('[data-unread-notifications]'), data.unread);
                    menu.querySelector('summary').setAttribute('aria-label', `Notifications, ${data.unread} unread`);
                    menu.querySelector('[data-mark-notifications]').hidden = !data.unread;
                    const list = menu.querySelector('[data-live-notifications]');
                    if (previousLists.get(list) !== data.notification_list && !list.contains(document.activeElement)) {
                        list.innerHTML = data.notification_list;
                        previousLists.set(list, data.notification_list);
                        document.dispatchEvent(new CustomEvent('ramza:localize-times', { detail: list }));
                    }
                });
                document.querySelectorAll('[data-message-shortcut]').forEach((link) => {
                    badge(link.querySelector('[data-unread-conversations]'), data.unread_conversations);
                    link.setAttribute('aria-label', `Messages, ${data.unread_conversations} unread conversations`);
                });
                document.querySelectorAll('[data-chat-thread]').forEach((thread) => {
                    const count = Number(data.threads[thread.dataset.chatThread] || 0);
                    const counter = thread.querySelector('[data-thread-count]');
                    badge(counter, count);
                    counter.setAttribute('aria-label', `${count} unread messages`);
                    thread.classList.toggle('has-unread', count > 0);
                });
            }
        } catch {
            // Keep the current inbox visible during a temporary connection issue.
        } finally {
            refreshing = false;
            if (!stopped && !document.hidden) timer = setTimeout(refresh, 20000);
        }
    }

    timer = setTimeout(refresh, 20000);
    document.addEventListener('visibilitychange', () => {
        if (document.hidden) clearTimeout(timer);
        else refresh();
    });
})();
