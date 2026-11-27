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

document.querySelectorAll('[data-freelancer-rail]').forEach((rail) => {
    const shell = rail.closest('[data-freelancer-shell]');
    const button = rail.querySelector('[data-rail-toggle]');
    const narrow = matchMedia('(max-width: 820px)');
    const preferenceKey = 'ramza.freelancer.sidebar';
    let preference;
    try {
        preference = localStorage.getItem(preferenceKey);
    } catch {
        // The sidebar remains usable when browser storage is unavailable.
    }

    function updateRail() {
        const expanded = preference ? preference === 'expanded' : !narrow.matches;
        shell.classList.toggle('is-compact', !expanded);
        shell.classList.toggle('is-mobile-expanded', narrow.matches && expanded);
        button.setAttribute('aria-expanded', String(expanded));
        button.setAttribute('aria-label', expanded ? 'Collapse workspace navigation' : 'Expand workspace navigation');
        button.querySelector('.freelancer-rail-label').textContent = expanded ? 'Collapse' : 'Expand';
    }

    button.hidden = false;
    button.addEventListener('click', () => {
        preference = button.getAttribute('aria-expanded') === 'true' ? 'collapsed' : 'expanded';
        rail.classList.toggle('just-collapsed', preference === 'collapsed');
        try {
            localStorage.setItem(preferenceKey, preference);
        } catch {
            // Keep the choice for the current page.
        }
        updateRail();
    });
    rail.addEventListener('pointerleave', () => rail.classList.remove('just-collapsed'));
    narrow.addEventListener('change', updateRail);
    updateRail();
});

document.querySelectorAll('[data-open-dialog]').forEach((button) => {
    const dialog = document.getElementById(button.dataset.openDialog);
    if (!dialog || typeof dialog.showModal !== 'function') return;
    button.addEventListener('click', () => dialog.showModal());
    dialog.addEventListener('click', (event) => { if (event.target === dialog) dialog.close(); });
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
    terms.addEventListener('click', (event) => {
        if (event.target === terms) terms.close();
    });
}

function bindWorkspaceFilters(root) {
    const key = 'ramza-filter-focus';
    const forms = root.querySelectorAll('.record-filters, .chat-thread-search, .workspace-filter');
    if (!forms.length) return;
    let restore;
    try {
        restore = JSON.parse(sessionStorage.getItem(key) || 'null');
        sessionStorage.removeItem(key);
    } catch {
        // Filters can still work in browsers that block session storage.
    }
    for (const form of forms) {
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
