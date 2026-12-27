(() => {
    const root = document.querySelector('.policy');
    const input = root.querySelector('#policy-query');
    const empty = root.querySelector('#policy-empty');
    const count = root.querySelector('#policy-count');
    const sections = Array.from(root.querySelectorAll('article'), article => ({
        article,
        link: root.querySelector('nav a[href="#' + article.id + '"]'),
        text: article.textContent.toLowerCase()
    }));

    function filter() {
        const query = input.value.trim().toLowerCase();
        let shown = 0;
        for (const {article, link, text} of sections) {
            const match = text.includes(query);
            article.hidden = link.hidden = !match;
            if (match) shown++;
        }
        count.textContent = query ? shown + ' of ' + sections.length + ' sections' : '';
        empty.hidden = shown > 0;
        scheduleUpdate();
    }
    function clear() {
        input.value = '';
        filter();
    }
    input.addEventListener('input', filter);
    empty.querySelector('button').addEventListener('click', () => {
        clear();
        input.focus();
    });
    root.querySelector('#policy-print').addEventListener('click', () => window.print());
    root.querySelector('.policy-facts').addEventListener('click', clear);
    const nav = root.querySelector('nav');
    const more = root.querySelector('#policy-more');
    function updateArrow() {
        more.disabled = nav.scrollTop + nav.clientHeight >= nav.scrollHeight - 1;
    }
    more.addEventListener('click', () => {
        nav.scrollBy({
            top: Math.max(44, nav.clientHeight - 60),
            behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'instant' : 'smooth'
        });
    });
    more.hidden = false;
    nav.addEventListener('scroll', updateArrow, {passive: true});
    new ResizeObserver(updateArrow).observe(nav);
    let current;
    let pending = false;
    function updateCurrent() {
        pending = false;
        updateArrow();
        const line = parseFloat(getComputedStyle(sections[0].article).scrollMarginTop) + 1;
        let next;
        for (const {article, link} of sections) {
            if (article.hidden) continue;
            next ??= link;
            if (article.getBoundingClientRect().top > line) break;
            next = link;
        }
        if (current === next) return;
        current?.removeAttribute('aria-current');
        current = next;
        if (!current) return;
        current.setAttribute('aria-current', 'location');
        const box = nav.getBoundingClientRect();
        const row = current.getBoundingClientRect();
        if (row.bottom > box.bottom) nav.scrollTop += row.bottom - box.bottom;
        else if (row.top < box.top) nav.scrollTop -= box.top - row.top;
    }
    function scheduleUpdate() {
        if (!pending) requestAnimationFrame(updateCurrent);
        pending = true;
    }
    window.addEventListener('scroll', scheduleUpdate, {passive: true});
    window.addEventListener('resize', scheduleUpdate);
    new ResizeObserver(scheduleUpdate).observe(root);
    filter();
})();
