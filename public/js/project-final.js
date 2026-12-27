(() => {
    document.querySelectorAll('.final-media img').forEach(image => {
        function unavailable() {
            const fallback = document.createElement('span');
            fallback.className = 'missing-preview';
            fallback.textContent = image.alt + ' unavailable';
            image.replaceWith(fallback);
        }
        image.addEventListener('error', unavailable, {once:true});
        if (image.complete && !image.naturalWidth) unavailable();
    });

    const timer = document.querySelector('.time-left[data-remaining]');
    if (!timer) return;
    const end = Date.now() + Number(timer.dataset.remaining) * 1000;
    function tick() {
        const remaining = end - Date.now();
        if (remaining <= 0) {
            timer.textContent = 'Review window closed';
            timer.parentElement.querySelector('[data-open-dialog]').hidden = true;
            document.querySelector('.project-next').textContent = 'Refresh to check final settlement.';
            return;
        }
        const minutes = Math.ceil(remaining / 60000);
        const hours = Math.floor(minutes / 60);
        const count = hours || minutes;
        timer.textContent = count + ' ' + (hours ? 'hour' : 'minute') + (count === 1 ? '' : 's') + ' left';
        setTimeout(tick, Math.min(remaining, 30000));
    }
    tick();
})();
