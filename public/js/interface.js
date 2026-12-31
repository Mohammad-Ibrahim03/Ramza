document.querySelectorAll('[data-navigation]').forEach((nav) => {
    const toggle = nav.querySelector('[data-nav-toggle]');
    const close = () => toggle.setAttribute('aria-expanded', 'false');
    toggle.hidden = false;
    toggle.addEventListener('click', () => {
        toggle.setAttribute('aria-expanded', String(toggle.getAttribute('aria-expanded') !== 'true'));
    });
    nav.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && toggle.getAttribute('aria-expanded') === 'true') {
            close();
            toggle.focus();
        }
    });
    nav.querySelectorAll('a').forEach((link) => link.addEventListener('click', close));
});

document.querySelectorAll('[data-gallery]').forEach((gallery) => {
    const cards = [...gallery.querySelectorAll('[data-gallery-card]')];
    const dots = [...gallery.querySelectorAll('[data-gallery-go]')];
    const announcement = gallery.querySelector('[data-gallery-status]');
    let current = 0;
    const reducedMotion = matchMedia('(prefers-reduced-motion: reduce)');
    let visible = false;

    function show(index, announce = true) {
        current = (index + cards.length) % cards.length;
        cards.forEach((card, position) => {
            const offset = (position - current + cards.length) % cards.length;
            card.dataset.position = offset > cards.length / 2 ? offset - cards.length : offset;
            card.tabIndex = offset === 0 ? 0 : -1;
            card.setAttribute('aria-hidden', String(offset !== 0));
        });
        dots.forEach((dot, position) => {
            if (position === current) dot.setAttribute('aria-current', 'true');
            else dot.removeAttribute('aria-current');
        });
        if (announce) announcement.textContent = cards[current].dataset.galleryCard;
    }

    gallery.classList.add('gallery-ready');
    gallery.querySelectorAll('[data-gallery-controls]').forEach((controls) => { controls.hidden = false; });
    gallery.querySelectorAll('[data-gallery-step]').forEach((button) => {
        button.addEventListener('click', () => show(current + Number(button.dataset.galleryStep)));
    });
    dots.forEach((dot, index) => dot.addEventListener('click', () => show(index)));
    gallery.addEventListener('keydown', (event) => {
        if (!['ArrowLeft', 'ArrowRight'].includes(event.key)) return;
        const focusWasOnCard = cards.includes(document.activeElement);
        event.preventDefault();
        show(current + (event.key === 'ArrowRight' ? 1 : -1));
        if (focusWasOnCard) cards[current].focus();
    });
    show(0);
    if (cards.length > 1) {
        new IntersectionObserver(([entry]) => { visible = entry.isIntersecting; }).observe(gallery);
        setInterval(() => {
            if (visible && !reducedMotion.matches && !document.hidden && !gallery.matches(':hover, :focus-within')) show(current + 1, false);
        }, 3000);
    }
});

const siteBar = document.querySelector('.landing-header');
if (siteBar) {
    const updateBar = () => siteBar.classList.toggle('is-compact', scrollY > 24);
    addEventListener('scroll', updateBar, {passive:true});
    updateBar();
}

document.querySelectorAll('[data-sidebar-shell]').forEach((shell) => {
    const rail = shell.querySelector('[data-sidebar-rail]');
    const button = shell.querySelector('[data-rail-toggle]');
    if (!rail || !button || button.getAttribute('aria-controls') !== rail.id) return;

    const admin = shell.dataset.sidebarShell === 'admin';
    const narrow = matchMedia(`(max-width: ${admin ? 1024 : shell.dataset.sidebarBreakpoint}px)`);
    const preferenceKey = `ramza.${shell.dataset.sidebarShell}.sidebar`;
    let preference;
    try {
        preference = localStorage.getItem(preferenceKey);
    } catch {
        // The current page still supports the toggle.
    }

    // Start the peek from the menu, then keep it open while crossing onto the edge button.
    const menu = rail.querySelector('.admin-rail-menu, .freelancer-rail-menu');
    if (menu) {
        menu.addEventListener('mouseenter', () => rail.setAttribute('data-peek', ''));
        rail.addEventListener('mouseleave', () => rail.removeAttribute('data-peek'));
    }

    const anchor = document.createComment('sidebar control');
    button.before(anchor);
    const brand = rail.querySelector('.freelancer-rail-brand') || (admin ? menu : null);
    let mobileOpen = false;
    function updateRail() {
        rail.removeAttribute('data-peek');
        const expanded = narrow.matches ? mobileOpen : preference !== 'collapsed';
        if (narrow.matches && expanded && brand) {
            if (admin) brand.prepend(button);
            else brand.append(button);
            menu.scrollTop = 0;
        } else if (narrow.matches) anchor.after(button);
        else rail.prepend(button);
        shell.classList.toggle('is-compact', !expanded);
        shell.classList.toggle('is-mobile-expanded', narrow.matches && expanded);
        if (admin) {
            shell.querySelector('.admin-section-body').inert = narrow.matches && expanded;
            rail.hidden = narrow.matches && !expanded;
        }
        button.setAttribute('aria-expanded', String(expanded));
        const label = expanded ? 'Collapse sidebar' : 'Expand sidebar';
        button.setAttribute('aria-label', label);
        button.title = label;
    }

    button.hidden = false;
    button.addEventListener('click', () => {
        if (narrow.matches) {
            mobileOpen = !mobileOpen;
            updateRail();
            button.focus({preventScroll: true});
            return;
        }
        preference = button.getAttribute('aria-expanded') === 'true' ? 'collapsed' : 'expanded';
        try {
            localStorage.setItem(preferenceKey, preference);
        } catch {
            // Keep the current page preference in memory.
        }
        updateRail();
    });
    function closeMobile() {
        mobileOpen = false;
        updateRail();
    }
    if (admin) rail.addEventListener('click', event => {
        if (mobileOpen && event.target === rail) closeMobile();
    });
    document.addEventListener('click', (event) => {
        if (!mobileOpen || rail.contains(event.target) || button.contains(event.target)) return;
        if (brand) {
            event.preventDefault();
            event.stopPropagation();
        }
        closeMobile();
    }, true);
    document.addEventListener('keydown', (event) => {
        if (mobileOpen && event.key === 'Escape') {
            closeMobile();
            button.focus({preventScroll: true});
        }
    });
    narrow.addEventListener('change', closeMobile);
    window.addEventListener('pageshow', () => { if (mobileOpen) closeMobile(); });
    updateRail();
});

// Keep the preview in the browser top layer and pin its pointer to the clicked jewel.
document.querySelectorAll('.work-star[popovertarget]').forEach(button => {
    const card = document.getElementById(button.getAttribute('popovertarget'));
    if (!card) return;
    const position = () => {
        const rect = button.getBoundingClientRect();
        const x = rect.left + rect.width / 2;
        const y = rect.top + rect.height / 2;
        const height = document.documentElement.clientHeight;
        const width = document.documentElement.clientWidth;
        if (y < 24 || y > height - 24) {
            card.hidePopover();
            return;
        }
        if (Math.max(x, width - x) < 275 && y + 330 < height) {
            card.dataset.side = 'below';
            card.style.width = Math.min(width - 24, 254) + 'px';
            const left = Math.max(12, Math.min(width - card.offsetWidth - 12, x - card.offsetWidth / 2));
            card.style.left = left + 'px';
            card.style.top = (y + 30) + 'px';
            card.style.setProperty('--tip', (x - left) + 'px');
            return;
        }
        const right = x < width / 2;
        card.dataset.side = right ? 'right' : 'left';
        card.style.width = Math.min(254, (right ? width - x : x) - 43) + 'px';
        const top = Math.max(8, Math.min(height - card.offsetHeight - 8, y - card.offsetHeight / 2));
        card.style.left = (right ? x + 30 : x - 30 - card.offsetWidth) + 'px';
        card.style.top = top + 'px';
        card.style.setProperty('--tip', (y - top) + 'px');
    };
    card.addEventListener('beforetoggle', event => {
        if (event.newState === 'open') requestAnimationFrame(() => {
            if (card.matches(':popover-open')) position();
        });
    });
    card.addEventListener('toggle', () => {
        const visible = card.matches(':popover-open');
        if (visible) position();
        for (const type of ['scroll','resize']) {
            if (visible) window.addEventListener(type, position, {passive:true});
            else window.removeEventListener(type, position);
        }
    });
});

document.addEventListener('cancel', event => {
    if (event.target.matches('dialog')) event.preventDefault();
}, true);
document.addEventListener('click', (event) => {
    const button = event.target.closest?.('[data-open-dialog]');
    if (!button) return;
    const dialog = document.getElementById(button.dataset.openDialog);
    if (!dialog || dialog.open || typeof dialog.showModal !== 'function') return;
    dialog.showModal();
});
const inlineDialog = document.querySelector('[data-auto-dialog]');
inlineDialog?.showModal?.();

document.querySelectorAll('[data-notification-menu], [data-account-menu]').forEach((menu) => {
    document.addEventListener('click', (event) => {
        if (menu.open && !menu.contains(event.target)) menu.open = false;
    });
    menu.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && menu.open) {
            menu.open = false;
            menu.querySelector('summary').focus();
        }
    });
});

const actionDialog = document.querySelector('[data-action-dialog]');
let pendingAction;
let confirmedAction;
document.addEventListener('submit', (event) => {
    const form = event.target;
    if (!form.matches('form[data-confirm-action]') || form === confirmedAction) return;
    if (form.dataset.confirmDecision && form.elements.namedItem('decision')?.value !== form.dataset.confirmDecision) return;
    if (!actionDialog?.showModal) {
        if (!window.confirm(form.dataset.confirmAction)) event.preventDefault();
        return;
    }
    event.preventDefault();
    if (actionDialog.open) return;
    pendingAction = { form, submitter: event.submitter };
    actionDialog.returnValue = '';
    actionDialog.querySelector('[data-action-message]').textContent = form.dataset.confirmAction;
    actionDialog.showModal();
});
actionDialog?.addEventListener('close', () => {
    const action = pendingAction;
    pendingAction = null;
    if (actionDialog.returnValue !== 'confirm' || !action?.form.isConnected) return;
    confirmedAction = action.form;
    try {
        action.form.requestSubmit(action.submitter ?? undefined);
    } finally {
        confirmedAction = null;
    }
});

const scrollTopButton = document.querySelector('[data-scroll-top]');
if (scrollTopButton) {
    const ring = scrollTopButton.querySelector('[data-scroll-ring]');
    function updateProgress() {
        const scrollable = document.documentElement.scrollHeight - innerHeight;
        const percent = scrollable > 0 ? Math.min(100, Math.max(0, 100 * scrollY / scrollable)) : 0;
        scrollTopButton.hidden = scrollY < 180;
        ring.style.strokeDashoffset = 100 - percent;
    }
    addEventListener('scroll', updateProgress, {passive:true});
    new ResizeObserver(updateProgress).observe(document.body);
    scrollTopButton.addEventListener('click', () => window.scrollTo({top:0, behavior:matchMedia('(prefers-reduced-motion: reduce)').matches ? 'instant' : 'smooth'}));
    updateProgress();
}

const transcript = document.querySelector('[data-chat-transcript]');
if (transcript && !new URLSearchParams(location.search).has('page')) transcript.scrollTop = transcript.scrollHeight;

const terms = document.querySelector('[data-terms-dialog]');
if (terms && typeof terms.showModal === 'function') {
    document.querySelectorAll('[data-terms-open]').forEach((link) => {
        link.addEventListener('click', (event) => {
            if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
            event.preventDefault();
            if (!terms.open) terms.showModal();
        });
    });

}

// Preview only records already rendered for this viewer. Server results remain authoritative.
const searchLabels = new WeakMap();
function previewSearch(root, value, status) {
    const fold = text => text.trim().toLowerCase().normalize('NFD').replace(/\p{M}/gu, '');
    const term = fold(value);
    root.toggleAttribute('data-previewing', !!term);
    for (const row of root.querySelectorAll('[data-local-search]')) {
        if (!searchLabels.has(row)) searchLabels.set(row, fold(row.dataset.localSearch));
        const match = !term || searchLabels.get(row).includes(term);
        row.toggleAttribute('data-local-miss', !match);
    }
    status.hidden = !term;
    status.textContent = !term ? '' : 'Loading...';
}

// Keep the live form (including caret and IME state) outside the refreshed results.
function bindResultSearch(form, output, search) {
    const status = document.createElement('p');
    status.setAttribute('role', 'status');
    status.hidden = true;
    form.after(status);
    let timer, active;
    const address = () => {
        const url = new URL(form.action);
        for (const [key, value] of new FormData(form)) {
            if (value.trim()) url.searchParams.set(key, value.trim());
        }
        return url;
    };
    let applied = address().href;

    function cancel() {
        clearTimeout(timer);
        active?.abort();
        active = null;
        if (output.hasAttribute('data-previewing')) previewSearch(output, '', status);
        output.removeAttribute('aria-busy');
        status.hidden = true;
    }
    async function refresh() {
        cancel();
        const url = address();
        if (url.href === applied || !form.reportValidity()) return;
        const request = active = new AbortController();
        output.setAttribute('aria-busy', 'true');
        status.hidden = false;
        previewSearch(output, search.value, status);
        if (status.hidden) {
            status.hidden = false;
            status.textContent = 'Loading...';
        }
        try {
            const response = await fetch(url, {
                headers: { 'X-Ramza-Workspace': 'fragment', 'X-Ramza-Search': 'results' },
                signal: request.signal, cache: 'no-store'
            });
            if (!response.ok || response.redirected) throw new Error();
            const doc = new DOMParser().parseFromString(await response.text(), 'text/html');
            if (active !== request) return;
            const incoming = doc.querySelector('[data-filter-output]');
            if (!incoming || response.headers.get('X-Ramza-Search') !== 'results') throw new Error();
            const total = form.parentElement.querySelector('[data-filter-total]');
            const count = incoming.dataset.resultCount;
            output.dataset.resultCount = count;
            if (total) {
                const label = total.dataset.resultLabel || (search.name === 'job_search' ? 'open position' : 'project');
                total.textContent = count + ' ' + label + (count === '1' ? '' : 's');
            }
            output.removeAttribute("data-previewing");
            output.replaceChildren(...incoming.childNodes);
            history.replaceState(history.state, '', url);
            applied = url.href;
            status.hidden = true;
            document.dispatchEvent(new CustomEvent('ramza:localize-times', {detail: output}));
            document.dispatchEvent(new CustomEvent('ramza:workspace-loaded', {detail: form.parentElement.parentElement}));
        } catch {
            if (active !== request) return;
            previewSearch(output, '', status);
            status.hidden = false;
            const retry = document.createElement('a');
            retry.href = url;
            retry.textContent = 'Open search results';
            status.replaceChildren('Search unavailable. ', retry);
        } finally {
            if (active === request) {
                active = null;
                output.removeAttribute('aria-busy');
            }
        }
    }
    form.addEventListener('input', event => {
        cancel();
        if (address().href === applied) return;
        previewSearch(output, search.value, status);
        if (!event.isComposing) timer = setTimeout(refresh, 450);
    });
    form.addEventListener('submit', event => {
        event.preventDefault();
        refresh();
    });
    window.addEventListener('pagehide', cancel);
}

function bindWorkspaceFilters(root) {
    const key = 'ramza-filter-focus';
    const forms = root.querySelectorAll('.record-filters, .workspace-filter');
    if (!forms.length) return;
    let restore;
    try {
        restore = JSON.parse(sessionStorage.getItem(key) || 'null');
        sessionStorage.removeItem(key);
    } catch {
        // Filters can still work in browsers that block session storage.
    }
    for (const form of forms) {
        if (form.dataset.searchBound) continue;
        const output = form.parentElement.querySelector('[data-filter-output]');
        const search = form.querySelector('input[type="search"]');
        if (output && search && window.AbortController) {
            form.dataset.searchBound = 'true';
            bindResultSearch(form, output, search);
            continue;
        }
        form.dataset.searchBound = 'true';
        let debounce;
        const formPath = new URL(form.action).pathname;
        const field = restore?.path === location.pathname && form.elements.namedItem(restore.field);
        if (field && formPath === restore.path) {
            field.focus({ preventScroll: true });
            if (restore.caret !== null && field instanceof HTMLInputElement) field.setSelectionRange(restore.caret, restore.caret);
            window.scrollTo(0, restore.scroll);
        }

        function apply(control) {
            clearTimeout(debounce);
            try {
                sessionStorage.setItem(key, JSON.stringify({
                    path: formPath, field: control.name, scroll: window.scrollY,
                    caret: control instanceof HTMLInputElement ? control.selectionStart : null,
                }));
            } catch {
                // Submitting the GET form does not depend on restoring focus.
            }
            form.requestSubmit();
        }

        form.addEventListener('change', ({ target }) => {
            if (target instanceof HTMLSelectElement) apply(target);
        });
        form.addEventListener('input', ({ target, isComposing }) => {
            if (!(target instanceof HTMLInputElement) || target.type !== 'search' || isComposing) return;
            clearTimeout(debounce);
            debounce = setTimeout(() => apply(target), 450);
        });
        form.addEventListener('submit', () => clearTimeout(debounce));
    }
}
bindWorkspaceFilters(document);
document.addEventListener('ramza:workspace-loaded', (event) => bindWorkspaceFilters(event.detail));

// Prefetch public CSS only. Never request the linked HTML, API or account data.
(() => {
    if (navigator.connection?.saveData || /2g/.test(navigator.connection?.effectiveType || '')) return;
    const requested = new Set(Array.from(document.querySelectorAll('link[rel="stylesheet"]'), link => link.href));
    const styles = Array.from(document.querySelectorAll('meta[data-route-style]'));
    let timer;
    function schedule(event) {
        const anchor = event.target.closest?.('a[href]');
        if (!anchor || anchor.contains(event.relatedTarget) || anchor.origin !== location.origin) return;
        clearTimeout(timer);
        const target = styles.find(item => anchor.pathname.startsWith(item.dataset.routeStyle));
        const resource = anchor.dataset.directoryStyle || target?.content;
        if (!resource) return;
        const url = new URL(resource, location.href);
        if (url.origin !== location.origin || !/^\/css\/(talent-directory|member|profile|job-opening|project-calendar|cv-lab|project-proof)\.css$/.test(url.pathname)) return;
        timer = setTimeout(() => {
            if (requested.has(url.href)) return;
            requested.add(url.href);
            const link = document.createElement('link');
            link.rel = 'prefetch';
            link.as = 'style';
            link.href = url.href;
            document.head.append(link);
        }, 180);
    }
    function cancel(event) {
        const anchor = event.target.closest?.('a[href]');
        if (anchor && !anchor.contains(event.relatedTarget)) clearTimeout(timer);
    }
    document.addEventListener('pointerover', schedule);
    document.addEventListener('pointerout', cancel);
    document.addEventListener('focusin', schedule);
    document.addEventListener('focusout', cancel);
})();
