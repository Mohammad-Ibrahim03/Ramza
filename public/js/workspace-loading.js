(() => {
    const motion = matchMedia('(prefers-reduced-motion: reduce)');
    function countUp(root) {
        if (motion.matches || !('IntersectionObserver' in window)) return;
        const observer = new IntersectionObserver((entries) => {
            for (const { target, isIntersecting } of entries) {
                if (!isIntersecting) continue;
                observer.unobserve(target);
                const end = Number(target.dataset.countUp);
                if (!Number.isFinite(end) || end === 0) continue;
                const original = target.textContent;
                const decimals = Number(target.dataset.countDecimals || 0);
                const formatter = new Intl.NumberFormat('en-US', { minimumFractionDigits: decimals, maximumFractionDigits: decimals });
                const start = performance.now();
                function frame(now) {
                    const progress = Math.min(1, (now - start) / 650);
                    const value = progress === 1 ? original
                        : (target.dataset.countPrefix || '') + formatter.format(end * (1 - (1 - progress) ** 3));
                    if (target.textContent !== value) target.textContent = value;
                    if (progress < 1) requestAnimationFrame(frame);
                }
                requestAnimationFrame(frame);
            }
        });
        root.querySelectorAll('[data-count-up]').forEach((target) => observer.observe(target));
    }

    const shell = document.querySelector('[data-workspace-loading]');
    countUp(document);
    if (!shell) return;
    const url = new URL(location.href);
    fetch(url, { headers: { 'X-Ramza-Workspace': 'fragment' }, cache: 'no-store' })
        .then(async (response) => {
            if (response.redirected) {
                location.assign(response.url);
                return;
            }
            if (!response.ok || response.headers.get('X-Ramza-Workspace') !== 'fragment') throw new Error('Workspace unavailable');
            shell.innerHTML = await response.text();
            shell.removeAttribute('aria-busy');
            delete shell.dataset.workspaceLoading;
            countUp(shell);
            document.dispatchEvent(new CustomEvent('ramza:localize-times', { detail: shell }));
            document.dispatchEvent(new CustomEvent('ramza:workspace-loaded', { detail: shell }));
        })
        .catch(() => {
            shell.removeAttribute('aria-busy');
            shell.textContent = 'Workspace data could not load. ';
            const retry = document.createElement('a');
            url.searchParams.set('full', '1');
            retry.href = url;
            retry.textContent = 'Load workspace';
            shell.append(retry);
        });
})();
