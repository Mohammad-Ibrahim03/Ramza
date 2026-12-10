const strip = document.querySelector('[data-popular-work]');
if (strip) {
    const track = strip.firstElementChild;
    const originals = [...track.children];
    const reducedMotion = matchMedia('(prefers-reduced-motion: reduce)');
    for (const card of originals) {
        const video = card.querySelector('video');
        if (!video) continue;
        card.addEventListener('pointerenter', () => video.play().catch(() => {}));
        card.addEventListener('pointerleave', () => video.pause());
        card.addEventListener('focus', () => video.play().catch(() => {}));
        card.addEventListener('blur', () => video.pause());
    }

    let visible = false;
    let position = 0;
    let previous = 0;
    let reset;
    function sync() {
        const gap = parseFloat(getComputedStyle(track).columnGap);
        reset = originals.at(-1).offsetLeft - originals[0].offsetLeft + originals.at(-1).offsetWidth + gap;
        track.querySelectorAll('[data-repeat]').forEach((node) => node.remove());
        if (reducedMotion.matches || originals.length < 2) {
            position = 0;
            return;
        }
        const repeats = Math.ceil(strip.clientWidth / reset);
        for (let index = 0; index < repeats * originals.length; index++) {
            const card = originals[index % originals.length];
            const copy = card.cloneNode(true);
            copy.dataset.repeat = '';
            copy.tabIndex = -1;
            copy.setAttribute('aria-hidden', 'true');
            const video = copy.querySelector('video');
            if (video) {
                copy.addEventListener('pointerenter', () => video.play().catch(() => {}));
                copy.addEventListener('pointerleave', () => video.pause());
            }
            track.append(copy);
        }
    }
    const observer = new IntersectionObserver(([entry]) => { visible = entry.isIntersecting; });
    observer.observe(strip);
    new ResizeObserver(sync).observe(strip);
    reducedMotion.addEventListener('change', sync);

    function step(now) {
        if (visible && !document.hidden && !reducedMotion.matches && originals.length > 1 && reset > 0
            && !strip.matches(':hover, :focus-within, :active')) {
            position = (position + Math.min(now - previous, 34) * .038) % reset;
            strip.scrollLeft = position;
        } else {
            position = strip.scrollLeft;
        }
        previous = now;
        requestAnimationFrame(step);
    }
    requestAnimationFrame(step);
}
