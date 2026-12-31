(() => {
    const endpoint = document.currentScript.dataset.inboxUrl;
    let timer;
    let refreshing = false;
    const previousLists = new WeakMap();
    const threadList = document.querySelector('[data-thread-list]');
    const threadRows = () => Array.from(threadList?.querySelectorAll('[data-chat-thread]') ?? []);
    const activeId = document.querySelector('[data-active-thread]')?.dataset.activeThread;
    const interval = 6000;
    let retryDelay = interval;
    let notificationRevision;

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
        const toast = document.createElement('a');
        toast.href = notification.destination;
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

    let orderChanged = false;
    function updatePreview(row, preview) {
        if (!preview || BigInt(preview.id) <= BigInt(row.dataset.previewId)) return false;
        orderChanged = true;
        row.dataset.previewId = preview.id;
        row.querySelector('[data-thread-preview]').textContent = preview.text;

        const counter = row.querySelector('[data-thread-count]');
        const time = row.querySelector('time') ?? document.createElement('time');
        time.dateTime = preview.timestamp;
        time.dataset.localTime = 'short-date';
        if (!time.isConnected) counter.before(time);
        document.dispatchEvent(new CustomEvent('ramza:localize-times', { detail: row }));
        return true;
    }

    function sortRows() {
        if (!orderChanged || !threadList.hasAttribute('data-sort-threads') || threadList.contains(document.activeElement)) return;
        orderChanged = false;
        const sorted = threadRows().sort((left, right) => {
            const a = BigInt(left.dataset.previewId);
            const b = BigInt(right.dataset.previewId);
            return a === b ? 0 : a > b ? -1 : 1;
        });
        const results = threadList.querySelector('[data-thread-results]');
        let anchor = results.firstElementChild;
        for (const row of sorted) {
            const contact = row.closest('[data-contact]') || row;
            if (contact !== anchor) results.insertBefore(contact, anchor);
            anchor = contact.nextElementSibling;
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
            if (notificationRevision) url.searchParams.set('notification_revision', notificationRevision);
            threadRows().slice(0, 20).forEach(row => url.searchParams.append('preview[]', row.dataset.chatThread));
            const response = await fetch(url, {
                headers: { Accept: 'application/json' }, cache: 'no-store', signal: AbortSignal.timeout(10000),
            });
            stopped = response.status === 401 || response.status === 403;
            if (response.ok) {
                const data = await response.json();
                retryDelay = interval;
                notifyNewItems(data.recent_notifications);
                let deferNotificationUpdate = false;
                document.querySelectorAll('[data-notification-menu]').forEach((menu) => {
                    badge(menu.querySelector('[data-unread-notifications]'), data.unread);
                    menu.querySelector('summary').setAttribute('aria-label', `Notifications, ${data.unread} unread`);
                    menu.querySelector('[data-mark-notifications]').hidden = !data.unread;
                    const list = menu.querySelector('[data-live-notifications]');
                    if (typeof data.notification_list === 'string' && previousLists.get(list) !== data.notification_list) {
                        if (list.contains(document.activeElement)) {
                            deferNotificationUpdate = true;
                        } else {
                            const template = document.createElement('template');
                            template.innerHTML = data.notification_list;
                            const incoming = template.content.querySelector('ul');
                            const current = list.querySelector('ul');
                            const fresh = [];
                            if (current && incoming) {
                                const old = new Map(Array.from(current.children, row => [row.id, row]));
                                let cursor = current.firstElementChild;
                                for (const row of Array.from(incoming.children)) {
                                    const prev = row.id && old.get(row.id);
                                    const keep = prev && prev.className === row.className
                                        && prev.querySelector('a')?.href === row.querySelector('a')?.href
                                        && prev.querySelector('strong')?.textContent === row.querySelector('strong')?.textContent
                                        && prev.querySelector('small')?.textContent === row.querySelector('small')?.textContent
                                        && prev.querySelector('time')?.dateTime === row.querySelector('time')?.dateTime;
                                    const node = keep ? prev : row;
                                    if (!keep) fresh.push(node);
                                    if (node !== cursor) current.insertBefore(node, cursor);
                                    cursor = node.nextElementSibling;
                                }
                                while (cursor) {
                                    const stale = cursor;
                                    cursor = cursor.nextElementSibling;
                                    stale.remove();
                                }
                            } else {
                                list.replaceChildren(template.content);
                                fresh.push(list);
                            }
                            previousLists.set(list, data.notification_list);
                            fresh.forEach(node => document.dispatchEvent(new CustomEvent('ramza:localize-times', { detail: node })));
                        }
                    }
                });
                if (!deferNotificationUpdate) notificationRevision = data.notification_revision;
                document.querySelectorAll('[data-message-shortcut]').forEach((link) => {
                    const count = data.unread_conversations - Number(Boolean(activeId && data.threads[activeId]));
                    badge(link.querySelector('[data-unread-conversations]'), count);
                    link.setAttribute('aria-label', `Messages, ${count} unread conversations`);
                });
                threadRows().forEach((thread) => {
                    const unread = id => id === activeId ? 0 : Number(data.threads[id] || 0);
                    const count = thread.dataset.chatThread === activeId ? 0
                        : thread.dataset.pairThreads.split(',').reduce((sum, id) => sum + unread(id), 0);
                    const counter = thread.querySelector('[data-thread-count]');
                    badge(counter, count);
                    counter.setAttribute('aria-label', `${count} unread messages`);
                    thread.classList.toggle('has-unread', count > 0);
                    updatePreview(thread, data.previews?.[thread.dataset.chatThread]);
                });
                if (threadList) sortRows();
            } else if (!stopped) {
                const retryAfter = Number(response.headers.get('Retry-After')) * 1000;
                retryDelay = Math.min(300000, Math.max(retryDelay * 2, Number.isFinite(retryAfter) ? retryAfter : 0));
            }
        } catch {
            retryDelay = Math.min(60000, retryDelay * 2);
        } finally {
            refreshing = false;
            if (!stopped && !document.hidden) timer = setTimeout(refresh, retryDelay);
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
