(() => {
    const endpoint = document.currentScript.dataset.inboxUrl;
    let timer;
    let refreshing = false;
    const previousLists = new WeakMap();
    const threadList = document.querySelector('[data-thread-list]');
    const threadRows = () => Array.from(threadList?.querySelectorAll('[data-chat-thread]') ?? []);
    const activeId = document.querySelector('[data-active-thread]')?.dataset.activeThread;
    const interval = 6000;

    const toastRegion = document.querySelector('[data-notification-toasts]');
    const initialList = document.querySelector('[data-live-notifications]');
    const toastQueue = [];
    let latestNotification = initialList
        ? Array.from(initialList.querySelectorAll('[id^="nav-notification-"]'), (item) => BigInt(item.id.slice('nav-notification-'.length)))
            .reduce((latest, id) => id > latest ? id : latest, 0n)
        : null;
    let toastTimer;

    function showNextToast() {
        if (!toastRegion || toastTimer || !toastQueue.length || document.hidden) return;
        const notification = toastQueue.shift();
        const toast = document.createElement('div');
        toast.className = 'notification-toast';

        const heading = document.createElement('strong');
        heading.textContent = notification.type === 'message.received' ? 'New message' : 'New notification';
        const message = document.createElement('p');
        message.textContent = notification.message || notification.title;
        toast.append(heading, message);
        toastRegion.replaceChildren(toast);

        toastTimer = setTimeout(() => {
            toastRegion.replaceChildren();
            toastTimer = null;
            showNextToast();
        }, 3000);
    }

    function notifyNewItems(items) {
        if (!toastRegion || !Array.isArray(items)) return;
        for (const notification of [...items].reverse()) {
            const id = BigInt(notification.id);
            if (latestNotification !== null && id > latestNotification && (notification.unread || notification.type === 'message.received')) {
                toastQueue.push(notification);
            }
        }
        if (items.length) {
            const newest = BigInt(items[0].id);
            if (latestNotification === null || newest > latestNotification) latestNotification = newest;
        } else if (latestNotification === null) {
            latestNotification = 0n;
        }
        showNextToast();
    }

    function badge(element, count) {
        element.textContent = count > 99 ? '99+' : count;
        element.hidden = count === 0;
    }

    function updatePreview(row, preview) {
        if (!preview || BigInt(preview.id) <= BigInt(row.dataset.previewId)) return false;
        row.dataset.previewId = preview.id;
        row.querySelector('[data-thread-preview]').textContent = preview.text;
        row.classList.toggle('awaiting-reply', !preview.sent);
        const counter = row.querySelector('[data-thread-count]');
        const time = row.querySelector('time') ?? document.createElement('time');
        time.dateTime = preview.timestamp;
        time.dataset.localTime = 'short-date';
        if (!time.isConnected) counter.before(time);
        document.dispatchEvent(new CustomEvent('ramza:localize-times', { detail: row }));
        return true;
    }

    function sortRows() {
        if (!threadList.hasAttribute('data-sort-threads') || threadList.contains(document.activeElement)) return;
        const sorted = threadRows().sort((left, right) => {
            const a = BigInt(left.dataset.previewId);
            const b = BigInt(right.dataset.previewId);
            return a === b ? 0 : a > b ? -1 : 1;
        });
        const results = threadList.querySelector('[data-thread-results]');
        let anchor = results.firstElementChild;
        for (const row of sorted) {
            if (row !== anchor) results.insertBefore(row, anchor);
            anchor = row.nextElementSibling;
        }
    }

    document.addEventListener('ramza:thread-message', (event) => {
        const activeThread = threadRows().find(row => row.dataset.chatThread === activeId);
        if (!activeThread) return;
        const message = event.detail;
        const text = (message.body || 'Image attachment').trim().replace(/\s+/gu, ' ');
        const preview = Array.from(text);
        if (updatePreview(activeThread, { ...message, text: preview.length > 65 ? preview.slice(0, 65).join('') + '...' : text })) sortRows();
    });

    async function refresh() {
        clearTimeout(timer);
        if (document.hidden || refreshing) return;
        refreshing = true;
        let stopped = false;
        try {
            const url = new URL(endpoint);
            threadRows().slice(0, 20).forEach(row => url.searchParams.append('preview[]', row.dataset.chatThread));
            const response = await fetch(url, { headers: { Accept: 'application/json' }, cache: 'no-store' });
            stopped = response.status === 401 || response.status === 403;
            if (response.ok) {
                const data = await response.json();
                notifyNewItems(data.recent_notifications);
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
                    const count = data.unread_conversations - Number(Boolean(activeId && data.threads[activeId]));
                    badge(link.querySelector('[data-unread-conversations]'), count);
                    link.setAttribute('aria-label', `Messages, ${count} unread conversations`);
                });
                threadRows().forEach((thread) => {
                    const count = thread.dataset.chatThread === activeId ? 0 : Number(data.threads[thread.dataset.chatThread] || 0);
                    const counter = thread.querySelector('[data-thread-count]');
                    badge(counter, count);
                    counter.setAttribute('aria-label', `${count} unread messages`);
                    thread.classList.toggle('has-unread', count > 0);
                    updatePreview(thread, data.previews?.[thread.dataset.chatThread]);
                });
                if (threadList) sortRows();
            }
        } catch {
            // Keep the current inbox visible during a temporary connection issue.
        } finally {
            refreshing = false;
            if (!stopped && !document.hidden) timer = setTimeout(refresh, interval);
        }
    }

    timer = setTimeout(refresh, interval);
    document.addEventListener('visibilitychange', () => {
        if (document.hidden) clearTimeout(timer);
        else {
            showNextToast();
            refresh();
        }
    });
})();
