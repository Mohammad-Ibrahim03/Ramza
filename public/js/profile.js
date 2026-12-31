const profileWorkspace = document.querySelector('[data-profile-workspace]');

if (profileWorkspace) {
    const path = profileWorkspace.dataset.profilePath;
    if (path && path !== location.pathname) {
        history.replaceState(history.state, '', path + location.search + location.hash);
    }
    startReviews(profileWorkspace);
}

function startReviews(container) {
    const slider = container.querySelector('[data-review-slider]');
    const slides = slider?.querySelectorAll('[data-review-slide]');
    if (!slides || slides.length < 2) return () => {};

    const reducedMotion = matchMedia('(prefers-reduced-motion: reduce)');
    const controls = slider.querySelector('[data-review-controls]');
    const status = slider.querySelector('[data-review-status]');
    let index = 0;
    let timer;

    function show(step, announce = false) {
        index = (index + step + slides.length) % slides.length;
        slides.forEach((slide, position) => { slide.hidden = position !== index; });
        if (announce) status.textContent = `Review ${index + 1} of ${slides.length}`;
    }

    function schedule() {
        clearInterval(timer);
        if (slider.isConnected && !reducedMotion.matches && !document.hidden && !slider.matches(':hover, :focus-within')) {
            timer = setInterval(() => show(1), 3000);
        }
    }

    controls.hidden = false;
    controls.querySelectorAll('[data-review-step]').forEach((button) => {
        button.addEventListener('click', () => show(Number(button.dataset.reviewStep), true));
    });
    slider.addEventListener('mouseenter', schedule);
    slider.addEventListener('mouseleave', schedule);
    slider.addEventListener('focusin', schedule);
    slider.addEventListener('focusout', () => setTimeout(schedule, 0));
    document.addEventListener('visibilitychange', schedule);
    show(0);
    schedule();
    return () => {
        clearInterval(timer);
        document.removeEventListener('visibilitychange', schedule);
    };
}

const allReviews = document.querySelector('[data-review-list-url]');
if (allReviews) {
    const list = allReviews.querySelector('[data-review-list]');
    const status = allReviews.querySelector('[data-review-list-status]');
    const more = allReviews.querySelector('[data-review-more]');
    const filter = allReviews.querySelector('[data-review-rating]');
    const endpoint = allReviews.dataset.reviewListUrl;
    const sentinel = allReviews.querySelector('[data-review-sentinel]');
    let trigger = sentinel;
    const observer = 'IntersectionObserver' in window ? new IntersectionObserver((entries) => {
        if (allReviews.open && entries.some((entry) => entry.target === trigger && entry.isIntersecting)) loadReviews();
    }, { root: allReviews, rootMargin: navigator.connection?.saveData ? '0px' : '0px 0px 320px 0px' }) : null;
    let next = endpoint;
    let loaded = 0;
    let pending;

    async function loadReviews() {
        if (!next || pending) return;
        const request = new AbortController();
        pending = request;
        observer?.disconnect();
        more.disabled = true;
        status.setAttribute('aria-busy', 'true');
        status.textContent = 'Loading reviews…';
        try {
            const response = await fetch(next, { headers: { Accept: 'application/json' }, signal: request.signal });
            if (!response.ok) throw new Error('Review request failed');
            const batch = await response.json();
            if (pending !== request) return;
            const scrollPosition = allReviews.scrollTop;
            const start = list.children.length;
            list.insertAdjacentHTML('beforeend', batch.html);
            trigger = navigator.connection?.saveData ? sentinel : list.children[start] ?? sentinel;
            document.dispatchEvent(new CustomEvent('ramza:localize-times', { detail: list }));
            loaded += batch.count;
            next = batch.next;
            status.textContent = loaded ? (next ? '' : 'All reviews loaded.') : 'No reviews match this rating.';
            more.hidden = !next || Boolean(observer);
            more.textContent = 'Show more';
            allReviews.scrollTop = scrollPosition;
            if (next && allReviews.open) observer?.observe(trigger);
        } catch {
            if (pending !== request) return;
            status.textContent = 'Could not load reviews. Please try again.';
            more.textContent = 'Try again';
            more.hidden = false;
        } finally {
            if (pending === request) {
                status.removeAttribute('aria-busy');
                pending = undefined;
                more.disabled = false;
            }
        }
    }

    filter.addEventListener('change', () => {
        pending?.abort();
        pending = undefined;
        observer?.disconnect();
        const url = new URL(endpoint);
        if (filter.value) url.searchParams.set('rating', filter.value);
        next = url.href;
        loaded = 0;
        trigger = sentinel;
        list.replaceChildren();
        allReviews.scrollTop = 0;
        more.hidden = true;
        loadReviews();
    });
    document.querySelector('[data-open-dialog="profile-all-reviews"]').addEventListener('click', () => {
        if (!loaded) loadReviews();
        else if (next && more.hidden) observer?.observe(trigger);
    });
    allReviews.addEventListener('close', () => {
        observer?.disconnect();
        if (!pending) return;
        pending.abort();
        pending = undefined;
        more.disabled = false;
        status.removeAttribute('aria-busy');
        status.textContent = '';
    });
    more.addEventListener('click', loadReviews);
}

;(() => {
    const list = document.querySelector('.profile-service-list');
    const more = document.querySelector('[data-more-services]');
    if (!list || !more) return;
    function hint() {
        const extra = list.scrollHeight - list.clientHeight;
        more.hidden = extra < 2;
        more.textContent = list.scrollTop >= extra - 2 ? 'Top ↑' : 'More ↓';
    }
    more.onclick = () => list.scrollTo({top: list.scrollTop + list.clientHeight >= list.scrollHeight - 2 ? 0 : list.scrollTop + list.clientHeight * .85});
    list.addEventListener('scroll', hint, {passive:true});
    new ResizeObserver(hint).observe(list);
    const toggle = document.querySelector('[data-order-toggle]');
    if (!toggle) return;
    const form = document.getElementById('service-order');
    const original = [...list.children];
    const key = 'ramza:forms:' + document.querySelector('script[data-session]').dataset.session + ':offer-order';
    let drag;
    function update() {
        [...list.children].forEach((row, i) => {
            row.querySelector('[data-shift="-1"]').disabled = !i;
            row.querySelector('[data-shift="1"]').disabled = i === original.length - 1;
        });
        try {
            if (form.hidden) sessionStorage.removeItem(key);
            else sessionStorage.setItem(key, JSON.stringify([...list.children].map(row => row.dataset.offer)));
        } catch {}
    }
    function edit(open) {
        toggle.hidden = open;
        toggle.setAttribute('aria-expanded',String(open));
        form.hidden = !open;
        list.classList.toggle('is-ordering', open);
        document.querySelector('[data-order-save]').hidden = !open;
        for (const row of original) {
            row.draggable = open;
            row.querySelector('.offer-move').hidden = !open;
        }
        update();
    }
    function move(row, target) {
        if (!target || row === target || !row) return;
        const down = Boolean(row.compareDocumentPosition(target) & Node.DOCUMENT_POSITION_FOLLOWING);
        if (down) target.after(row); else target.before(row);
        update();
        form.querySelector('[data-move-status]').textContent = row.querySelector('strong').textContent + ' moved to position ' + ([...list.children].indexOf(row)+1);
        row.scrollIntoView({block:'nearest'});
    }
    toggle.onclick = () => edit(true);
    document.querySelector('[data-order-cancel]').onclick = () => {list.append(...original);edit(false);toggle.focus()};
    list.addEventListener('click', e => {
        const button = e.target.closest('[data-shift]');
        if (!button) return;
        const row = button.closest('[data-offer]');
        move(row, button.dataset.shift === '1' ? row.nextElementSibling : row.previousElementSibling);
        (button.disabled ? row.querySelector('[data-shift]:enabled') : button).focus();
    });
    list.addEventListener('dragstart', e => {
        if (form.hidden) return;
        drag = e.target.closest('[data-offer]');
        e.dataTransfer.setData('text/plain',drag.dataset.offer);
    });
    list.addEventListener('dragover', e => {if (drag) e.preventDefault()});
    list.addEventListener('dragend', () => drag = null);
    list.addEventListener('drop', e => {
        if (!drag) return;
        e.preventDefault();
        move(drag,e.target.closest('[data-offer]'));
        drag = null;
    });
    try {
        const saved = JSON.parse(sessionStorage.getItem(key));
        const rows = new Map(original.map(row => [row.dataset.offer,row]));
        if (performance.getEntriesByType('navigation')[0]?.type === 'reload' && Array.isArray(saved) &&
            saved.length === rows.size && new Set(saved).size === rows.size && saved.every(id => rows.has(id))) {
            list.append(...saved.map(id => rows.get(id)));
            edit(true);
        } else sessionStorage.removeItem(key);
    } catch {}
})();
