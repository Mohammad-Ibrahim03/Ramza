(() => {
    const key = 'ramza.theme';
    const root = document.documentElement;
    let theme = 'dark';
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
        if (!event.target.closest('[data-theme-switch]')) return;
        apply(theme === 'dark' ? 'light' : 'dark');
        try { localStorage.setItem(key, theme); } catch { /* Storage is optional. */ }
    });
    window.addEventListener('storage', (event) => {
        if (event.key === key) apply(event.newValue === 'light' ? 'light' : 'dark');
    });
})();
