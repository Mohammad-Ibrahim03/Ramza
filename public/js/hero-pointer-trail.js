(() => {
    const canvas = document.querySelector('.hero-pointer-trail');
    const context = canvas?.getContext('2d');
    if (!context) return;

    const hero = canvas.parentElement;
    const root = document.documentElement;
    const allowed = matchMedia('(hover: hover) and (pointer: fine) and (prefers-reduced-motion: no-preference)');
    const trail = [];
    const stars = [];
    let pointer;
    let frame = 0;

    function reset() {
        cancelAnimationFrame(frame);
        frame = 0;
        pointer = undefined;
        trail.length = 0;
        stars.length = 0;
        canvas.hidden = true;
        hero.classList.remove('has-hero-pointer');
    }

    function paint(now) {
        frame = 0;
        context.clearRect(0, 0, canvas.width, canvas.height);
        while (trail.length && now - trail[0].time >= 220) trail.shift();
        while (stars.length && now - stars[0].time >= 420) stars.shift();

        context.lineCap = 'round';
        for (const point of trail) {
            const strength = 1 - (now - point.time) / 220;
            context.strokeStyle = `rgba(201, 151, 255, ${strength * .72})`;
            context.lineWidth = 1 + strength * 2;
            context.beginPath();
            context.moveTo(point.fromX, point.fromY);
            context.lineTo(point.x, point.y);
            context.stroke();
        }

        for (const star of stars) {
            const age = Math.max(0, now - star.time) / 420;
            const x = star.x + star.dx * age;
            const y = star.y + star.dy * age;
            context.fillStyle = `rgba(232, 200, 255, ${(1 - age) * .85})`;
            context.beginPath();
            context.moveTo(x, y - 3);
            context.lineTo(x + 1, y - 1);
            context.lineTo(x + 3, y);
            context.lineTo(x + 1, y + 1);
            context.lineTo(x, y + 3);
            context.lineTo(x - 1, y + 1);
            context.lineTo(x - 3, y);
            context.lineTo(x - 1, y - 1);
            context.fill();
        }

        context.fillStyle = '#f3dcff';
        context.shadowColor = '#b76aff';
        context.shadowBlur = 10;
        context.beginPath();
        context.arc(pointer.x, pointer.y, 3, 0, Math.PI * 2);
        context.fill();
        context.shadowBlur = 0;

        if (trail.length || stars.length) frame = requestAnimationFrame(paint);
    }

    hero.addEventListener('pointermove', (event) => {
        if (root.dataset.bsTheme !== 'dark' || !allowed.matches || event.pointerType !== 'mouse'
            || event.target.closest('a, button, input, select, textarea, label')) {
            if (pointer) reset();
            return;
        }

        const bounds = hero.getBoundingClientRect();
        const next = { x: event.clientX - bounds.left, y: event.clientY - bounds.top, time: performance.now() };
        if (!pointer) {
            canvas.width = Math.ceil(bounds.width);
            canvas.height = Math.ceil(bounds.height);
            canvas.hidden = false;
            hero.classList.add('has-hero-pointer');
        } else {
            const distance = Math.hypot(next.x - pointer.x, next.y - pointer.y);
            if (distance > 0 && distance < 90) {
                trail.push({ ...next, fromX: pointer.x, fromY: pointer.y });
                if (trail.length > 30) trail.shift();
                if (distance >= 4) {
                    stars.push({ ...pointer, time: next.time, dx: (Math.random() - .5) * 28, dy: (Math.random() - .5) * 28 });
                    if (stars.length > 28) stars.shift();
                }
            }
        }
        pointer = next;
        if (!frame) frame = requestAnimationFrame(paint);
    }, { passive: true });

    hero.addEventListener('pointerleave', reset);
    window.addEventListener('scroll', reset, { passive: true });
    window.addEventListener('resize', reset);
    window.addEventListener('blur', reset);
    allowed.addEventListener('change', reset);
    new MutationObserver(reset).observe(root, { attributes: true, attributeFilter: ['data-bs-theme'] });
})();
