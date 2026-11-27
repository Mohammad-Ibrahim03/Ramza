const timeline = document.querySelector('[data-project-timeline]');
if (timeline) {
    timeline.classList.add('is-enhanced');
    const milestones = [...timeline.children];
    let pending = false;
    function drawTimeline() {
        const bounds = timeline.getBoundingClientRect();
        const focusLine = innerHeight * .62;
        const first = milestones[0].offsetTop + milestones[0].offsetHeight / 2;
        const last = milestones.at(-1).offsetTop + milestones.at(-1).offsetHeight / 2;
        const progress = Math.min(last, Math.max(first, focusLine - bounds.top));
        timeline.style.setProperty('--line-start', first + 'px');
        timeline.style.setProperty('--line-end', (bounds.height - last) + 'px');
        timeline.style.setProperty('--line-progress', (progress - first) + 'px');
        milestones.forEach((item) => item.classList.toggle('is-lit', item.offsetTop + item.offsetHeight / 2 <= focusLine - bounds.top));
        pending = false;
    }
    function requestDraw() {
        if (!pending) requestAnimationFrame(drawTimeline);
        pending = true;
    }
    addEventListener('scroll', requestDraw, {passive:true});
    new ResizeObserver(requestDraw).observe(timeline);
    requestDraw();
}

const collection = document.querySelector('[data-reel-collection]');
if (collection) {
    const cards = [...collection.querySelectorAll('[data-reel-card]')];
    const videoToggle = collection.querySelector('[data-reel-toggle]');
    const soundToggle = collection.querySelector('[data-reel-audio]');
    let paused = matchMedia('(prefers-reduced-motion: reduce)').matches;
    let enabled = false;
    let hovered;
    let audioContext;
    let source;
    const decoded = new Map();
    let reelsVisible = false;

    function stopSound() {
        source?.stop();
        source = undefined;
    }

    async function playSound(card) {
        if (!enabled || paused || !reelsVisible || card !== hovered || document.hidden) return;
        const url = card.dataset.reelTrack;
        if (!decoded.has(url)) {
            decoded.set(url, fetch(url).then((response) => {
                if (!response.ok) throw new Error('Reel soundtrack unavailable');
                return response.arrayBuffer();
            }).then((bytes) => audioContext.decodeAudioData(bytes)).catch(() => null));
        }
        const buffer = await decoded.get(url);
        if (!buffer || card !== hovered || !enabled || paused || !reelsVisible || document.hidden || audioContext.state !== 'running') return;
        stopSound();
        source = audioContext.createBufferSource();
        source.buffer = buffer;
        source.loop = true;
        source.connect(audioContext.destination);
        source.start(0, card.querySelector('video').currentTime % buffer.duration);
    }

    function updateVideos() {
        const running = reelsVisible && !paused && !document.hidden;
        cards.forEach((card) => {
            const video = card.querySelector('video');
            if (running) video.play().catch(() => {});
            else video.pause();
        });
        videoToggle.textContent = paused ? 'Play reels' : 'Pause reels';
        if (running && hovered) playSound(hovered);
        else stopSound();
    }

    videoToggle.hidden = false;
    videoToggle.addEventListener('click', () => { paused = !paused; updateVideos(); });
    if (window.AudioContext) {
        soundToggle.hidden = false;
        soundToggle.addEventListener('click', async () => {
            enabled = !enabled;
            if (enabled) {
                audioContext ??= new AudioContext();
                try { await audioContext.resume(); } catch { enabled = false; }
                if (hovered) playSound(hovered);
            } else stopSound();
            soundToggle.setAttribute('aria-pressed', String(enabled));
            soundToggle.textContent = enabled ? 'Disable hover sound' : 'Enable hover sound';
        });
        cards.forEach((card) => {
            card.addEventListener('pointerenter', (event) => {
                if (event.pointerType === 'touch') return;
                hovered = card;
                playSound(card);
            });
            card.addEventListener('pointerleave', () => {
                if (hovered === card) hovered = undefined;
                stopSound();
            });
        });
    }
    document.addEventListener('visibilitychange', updateVideos);
    new IntersectionObserver(([entry]) => {
        reelsVisible = entry.isIntersecting;
        updateVideos();
    }, { rootMargin: '120px 0px' }).observe(collection);
    updateVideos();
}

document.querySelectorAll('[data-sponsored-slider]').forEach((slider) => {
    const track = slider.querySelector('.sponsored-track');
    const cards = Array.from(track.children);
    const controls = slider.querySelector('[data-sponsored-controls]');
    const reduceMotion = matchMedia('(prefers-reduced-motion: reduce)');
    const copies = [];
    const counted = new Set();
    const token = document.querySelector('meta[name="csrf-token"]').content;
    const impressions = new IntersectionObserver((entries) => {
        for (const entry of entries) {
            const url = entry.target.dataset.adImpression;
            if (entry.intersectionRatio < .5 || document.hidden || counted.has(url) ||
                localStorage.getItem('sanaa-analytics') !== 'yes') continue;
            counted.add(url);
            fetch(url, { method: 'POST', headers: { 'X-CSRF-TOKEN': token, Accept: 'application/json' }, keepalive: true })
                .then((response) => { if (!response.ok) counted.delete(url); })
                .catch(() => counted.delete(url));
        }
    }, { threshold: .5 });
    const speed = 42;
    let cycleWidth = 0;
    let position = 0;
    let lastScroll = 0;
    let lastFrame;
    let visible = false;
    let touching = false;

    function configure() {
        impressions.disconnect();
        copies.splice(0).forEach((card) => card.remove());
        track.classList.toggle('is-ticker', cards.length > 1 && !reduceMotion.matches);
        if (track.classList.contains('is-ticker')) {
            const stride = cards[1].offsetLeft - cards[0].offsetLeft;
            const needed = stride > 0 ? Math.ceil(track.clientWidth / stride) + 1 : 0;
            for (let index = 0; index < needed; index++) {
                const copy = cards[index % cards.length].cloneNode(true);
                copy.setAttribute('aria-hidden', 'true');
                copy.querySelector('a').tabIndex = -1;
                copies.push(copy);
            }
            track.append(...copies);
        }
        cycleWidth = copies.length ? copies[0].offsetLeft - cards[0].offsetLeft : 0;
        position = cycleWidth ? track.scrollLeft % cycleWidth : track.scrollLeft;
        track.scrollLeft = position;
        lastScroll = track.scrollLeft;
        controls.hidden = track.scrollWidth - track.clientWidth < 2;
        [...cards, ...copies].forEach((card) => impressions.observe(card));
    }

    function tick(now) {
        const delta = lastFrame === undefined ? 0 : Math.min(50, now - lastFrame);
        lastFrame = now;
        if (cycleWidth && visible && !document.hidden && !touching && !slider.matches(':hover') && !slider.querySelector(':focus-visible')) {
            if (track.scrollLeft !== lastScroll) position = track.scrollLeft;
            position = (position + speed * delta / 1000) % cycleWidth;
            track.scrollLeft = position;
            lastScroll = track.scrollLeft;
        }
    }

    controls.querySelectorAll('[data-sponsored-step]').forEach((button) => {
        button.addEventListener('click', () => {
            const gap = parseFloat(getComputedStyle(track).columnGap) || 0;
            const distance = cards[0].getBoundingClientRect().width + gap;
            const maximum = track.scrollWidth - track.clientWidth;
            const direction = Number(button.dataset.sponsoredStep);
            const target = direction < 0 && track.scrollLeft < 2 ? (cycleWidth || maximum) - (cycleWidth ? distance : 0)
                : track.scrollLeft + direction * distance;
            track.scrollTo({ left: target > maximum ? 0 : target, behavior: reduceMotion.matches ? 'instant' : 'smooth' });
        });
    });
    track.addEventListener('touchstart', () => { touching = true; }, { passive: true });
    for (const event of ['touchend', 'touchcancel']) {
        track.addEventListener(event, () => { touching = false; }, { passive: true });
    }
    reduceMotion.addEventListener('change', configure);
    document.querySelector('[data-choice="yes"]')?.addEventListener('click', () => {
        [...cards, ...copies].forEach((card) => { impressions.unobserve(card); impressions.observe(card); });
    });
    let frameRunning = false;
    function syncTicker() {
        if (!visible || document.hidden || frameRunning) return;
        frameRunning = true;
        lastFrame = undefined;
        requestAnimationFrame(frame);
    }
    function frame(now) {
        if (!visible || document.hidden) {
            frameRunning = false;
            return;
        }
        tick(now);
        requestAnimationFrame(frame);
    }
    document.addEventListener('visibilitychange', syncTicker);
    new IntersectionObserver(([entry]) => { visible = entry.isIntersecting; syncTicker(); }).observe(track);
    new ResizeObserver(configure).observe(track);
    configure();
});
