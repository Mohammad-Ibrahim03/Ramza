(() => {
    const key = 'ramza.theme';
    const root = document.documentElement;
    let theme = 'dark';
    let transition;
    try {
        if (localStorage.getItem(key) === 'light') theme = 'light';
    } catch {
        // The switch works for the current page without persistent storage.
    }
    function apply(next) {
        theme = next;
        root.dataset.bsTheme = theme;
        const light = theme === 'light';
        document.querySelector('meta[name="theme-color"]')?.setAttribute('content', light ? '#F8F5FC' : '#11101b');
        document.querySelectorAll('[data-theme-switch]').forEach((button) => button.setAttribute('aria-checked', String(light)));
    }
    apply(theme);
    document.addEventListener('DOMContentLoaded', () => apply(theme), { once: true });
    document.addEventListener('click', (event) => {
        const button = event.target.closest('[data-theme-switch]');
        if (!button) return;
        const change = () => {
            apply(theme === 'dark' ? 'light' : 'dark');
            try { localStorage.setItem(key, theme); } catch { /* Storage is optional. */ }
        };
        if (!document.startViewTransition ||
            matchMedia('(prefers-reduced-motion: reduce)').matches) return change();
        if (transition) return;

        const rect = button.getBoundingClientRect();
        root.style.setProperty('--origin-x', (rect.left + rect.width / 2) + 'px');
        root.style.setProperty('--origin-y', (rect.top + rect.height / 2) + 'px');
        const header = document.querySelector('.landing-header');
        const headerBottom = header?.getBoundingClientRect().bottom ?? 0;
        const anchors = [...document.querySelectorAll('.print-art,.portrait-link,.process-panel,.talent-card-photo,.reel-card,.membership-card,.portfolio-cover,.profile-cover-media,.member-cover,.case-cover,.proof-thumb,.popular-work-cover')]
            .filter(node => {
                const box = node.getBoundingClientRect();
                return box.width && box.top < innerHeight && box.bottom > headerBottom && box.top >= headerBottom && !node.closest('[inert]');
            });
        anchors.forEach((node,i) => node.style.viewTransitionName = 'anchor-' + i);
        root.classList.add('ramza-theme-transition');
        const cleanup = () => {
            anchors.forEach(node => node.style.removeProperty('view-transition-name'));
            root.classList.remove('ramza-theme-transition');
            root.style.removeProperty('--origin-x');
            root.style.removeProperty('--origin-y');
            transition = null;
        };
        try {
            transition = document.startViewTransition(change);
            transition.finished.then(cleanup, cleanup);
        } catch {
            cleanup();
            change();
        }
    });
    window.addEventListener('storage', (event) => {
        if (event.key === key) apply(event.newValue === 'light' ? 'light' : 'dark');
    });
})();
