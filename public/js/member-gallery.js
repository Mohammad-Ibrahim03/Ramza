document.querySelectorAll('[data-member-gallery]').forEach(section => {
    const dialog = section.querySelector('dialog');
    if (!dialog) return;
    const samples = section.querySelector('[data-samples]');
    const list = section.dataset.memberGallery;
    const rotating = list === 'reviews' && section.dataset.page === '1';
    const results = dialog.querySelector('[data-results]');
    const more = dialog.querySelector('[data-next]');
    const status = dialog.querySelector('[data-loading]');
    let next = section.dataset.page === '1' ? (section.dataset.more === '1' ? 2 : null) : 1;
    if (next !== 1) results.append(...Array.from(samples.children, node => node.cloneNode(true)));
    more.hidden = !next;
    let busy = false;
    let stars = '';
    let unfilteredNext;
    let controller;
    const filtered = results.cloneNode(false);
    filtered.removeAttribute('data-results');
    filtered.hidden = true;
    results.after(filtered);
    const observer = new IntersectionObserver(entries => {
        if (dialog.open && entries.some(entry => entry.isIntersecting)) load();
    }, {root:dialog, rootMargin:navigator.connection?.saveData ? '0px' : '0px 0px 320px'});
    async function load() {
        if (!next || busy) return;
        busy = true;
        status.setAttribute('aria-busy', 'true');
        const request = controller = new AbortController();
        observer.unobserve(more);
        more.disabled = true;
        status.textContent = 'Loading…';
        try {
            const url = new URL(location.href);
            url.search = '';
            url.searchParams.set(list, next);
            if (stars) url.searchParams.set('stars', stars);
            const response = await fetch(url, {signal:request.signal, headers:{'X-Member-List':list, Accept:'application/json'}});
            if (!response.ok) throw new Error();
            const page = await response.json();
            if (controller !== request) return;
            const batch = document.createElement('template');
            batch.innerHTML = page.html;
            if (rotating && !stars) {
                for (const item of batch.content.children) {
                    const slide = item.cloneNode(true);
                    slide.hidden = true;
                    samples.append(slide);
                }
            }
            const target = stars ? filtered : results;
            target.append(batch.content);
            next = page.next;
            more.hidden = !next;
            status.textContent = target.children.length ? '' : 'No reviews with this rating yet.';
            if (next && dialog.open) observer.observe(more);
        } catch {
            if (controller !== request) return;
            status.textContent = 'Could not load this page. Try again.';
        } finally {
            if (controller === request) {
                status.removeAttribute('aria-busy');
                more.disabled = busy = false;
            }
        }
    }
    function selectRating(value) {
        if (stars === value) return;
        controller?.abort();
        controller = null;
        status.removeAttribute('aria-busy');
        observer.disconnect();
        if (!stars) unfilteredNext = next;
        stars = value;
        next = stars ? 1 : unfilteredNext;
        for (const button of dialog.querySelectorAll('[data-stars]')) {
            button.setAttribute('aria-pressed', String(button.dataset.stars === stars));
        }
        filtered.replaceChildren();
        filtered.hidden = !stars;
        results.hidden = !!stars;
        more.disabled = busy = false;
        more.hidden = !next;
        status.textContent = '';
        dialog.scrollTop = 0;
        if (stars) load();
        else if (next && dialog.open) observer.observe(more);
    }
    dialog.querySelectorAll('[data-stars]').forEach(button =>
        button.addEventListener('click', () => selectRating(button.dataset.stars)));
    more.addEventListener('click', load);
    section.querySelector('[data-open-dialog]').addEventListener('click', () => {
        if (next && list === 'work') load();
        else if (next) observer.observe(more);
    });
    dialog.addEventListener('close', () => {
        observer.disconnect();
        controller?.abort();
        controller = null;
        status.removeAttribute('aria-busy');
        status.textContent = '';
        more.disabled = busy = false;
        selectRating('');
    });

    const position = section.querySelector('[data-position]');
    if (!position) return;
    const slides = samples.children;
    let index = 0;
    let timer;
    let visible = false;
    const visibility = new IntersectionObserver(([entry]) => {
        visible = entry.isIntersecting;
        schedule();
    });
    visibility.observe(samples);
    const reduced = matchMedia('(prefers-reduced-motion: reduce)');
    function schedule() {
        clearTimeout(timer);
        if (visible && !document.hidden && !dialog.open && !reduced.matches && !section.matches(':hover,:focus-within')) {
            timer = setTimeout(() => show(1), 7000);
        }
    }
    function fitReviews() {
        const second = slides[index + 1];
        const count = rotating && next ? position.dataset.position : slides.length;
        position.textContent = (index + 1) + ' / ' + count;
        if (!second) return;
        second.hidden = false;
        const fits = [slides[index], second].every(row => {
            const message = row.querySelector('.message');
            return row.scrollHeight <= row.clientHeight + 1 &&
                (!message || message.scrollHeight <= Math.ceil(2 * parseFloat(getComputedStyle(message).lineHeight)));
        });
        second.hidden = !fits;
        if (fits) position.textContent = (index + 1) + '–' + (index + 2) + ' / ' + count;
    }
    new ResizeObserver(fitReviews).observe(samples);
    document.fonts.ready.then(fitReviews);
    async function show(step) {
        if (rotating && step > 0 && index === slides.length - 1 && next) {
            if (busy) return;
            await load();
        }
        index = (index + slides.length + step) % slides.length;
        Array.from(slides).forEach((slide, i) => slide.hidden = i !== index);
        fitReviews();
        schedule();
    }
    for (const event of ['mouseenter','mouseleave','focusin','focusout']) {
        section.addEventListener(event, () => requestAnimationFrame(schedule));
    }
    document.addEventListener('visibilitychange', schedule);
    reduced.addEventListener('change', schedule);
    dialog.addEventListener('close', schedule);
    show(0);
});
