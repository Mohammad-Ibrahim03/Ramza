(() => {
    const dialog = document.querySelector('#work-selection');
    if (!dialog) return;
    const list = dialog.querySelector('ol');
    const newest = [...list.children];
    const saved = newest.filter(row => Number(row.dataset.position) < 0)
        .sort((a, b) => a.dataset.position - b.dataset.position);
    const initial = [...saved, ...newest.filter(row => !saved.includes(row))];
    const preview = dialog.querySelector('.selection-preview');
    const values = dialog.querySelector('[data-values]');
    let mode = 'selected', automatic = !saved.length, drag, frame;

    function render() {
        const rows = [...list.children];
        const picks = rows.slice(0, 3);
        const mosaic = [rows[0], ...newest.filter(row => row !== rows[0])];
        const shown = { selected: picks, grid: newest.slice(0, 3), mosaic: mosaic.slice(0, 2) }[mode];
        preview.dataset.layout = mode;
        preview.replaceChildren(...shown.map(row => {
            const card = document.createElement('div');
            card.append(row.querySelector('.selection-art').cloneNode(true), row.querySelector('.selection-name').cloneNode(true));
            return card;
        }));
        dialog.querySelector('small').textContent = mode === 'grid' ? 'Grid always shows newest first.'
            : automatic ? 'Automatic · New public projects appear first.' : 'Custom · Remaining projects follow newest first.';
        const unchanged = picks.every((row, i) => row === initial[i]);
        const selected = saved.length && unchanged ? saved : picks;
        values.replaceChildren(...(automatic ? [null] : selected).map(row => {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = row ? 'selected[]' : 'automatic';
            input.value = row ? row.dataset.id : '1';
            return input;
        }));
        rows.forEach((row, i) => {
            row.querySelector('[data-shift="-1"]').disabled = i === 0;
            row.querySelector('[data-shift="1"]').disabled = i === rows.length - 1;
        });
    }
    function restore() {
        automatic = !saved.length;
        list.replaceChildren(...initial);
        render();
    }
    restore();
    dialog.addEventListener('close', restore);
    dialog.querySelectorAll('[data-dismiss]').forEach(btn => btn.onclick = () => dialog.close());
    dialog.querySelector('[data-reset]').onclick = () => {
        automatic = true;
        list.replaceChildren(...newest);
        list.scrollTop = 0;
        render();
    };
    dialog.querySelectorAll('[data-mode]').forEach(btn => btn.onclick = () => {
        mode = btn.dataset.mode;
        dialog.querySelectorAll('[data-mode]').forEach(tab => tab.setAttribute('aria-pressed', tab === btn));
        render();
    });
    function move(row, target, after) {
        if (!target || target === row) return;
        const changesPicks = row.matches(':nth-child(-n+3)') || target.matches(':nth-child(-n+3)');
        list.insertBefore(row, after ? target.nextElementSibling : target);
        if (changesPicks) automatic = false;
        render();
    }
    list.addEventListener('click', event => {
        const button = event.target.closest('[data-shift]');
        if (!button) return;
        const row = button.closest('li');
        const down = button.dataset.shift === '1';
        move(row, down ? row.nextElementSibling : row.previousElementSibling, down);
        (button.disabled ? row.querySelector('[data-shift]:enabled') : button)?.focus();
    });
    function updateDrag() {
        const {row, y} = drag;
        const box = list.getBoundingClientRect();
        const speed = y < box.top + 26 ? -8 : y > box.bottom - 26 ? 8 : 0;
        list.scrollTop += speed;
        const hit = document.elementFromPoint(box.left + box.width / 2,
            Math.max(box.top + 2, Math.min(box.bottom - 2, y)))?.closest('li');
        if (hit && hit.parentNode === list && hit !== row) {
            const after = !!(row.compareDocumentPosition(hit) & Node.DOCUMENT_POSITION_FOLLOWING);
            move(row, hit, after);
        }
        frame = speed ? requestAnimationFrame(updateDrag) : 0;
    }
    list.addEventListener('pointerdown', event => {
        if (!event.target.closest('.selection-handle') || drag || event.button !== 0) return;
        list.setPointerCapture(event.pointerId);
        drag = {id: event.pointerId, row: event.target.closest('li'), y: event.clientY};
        drag.row.classList.add('moving');
    });
    list.addEventListener('pointermove', event => {
        if (drag?.id !== event.pointerId) return;
        drag.y = event.clientY;
        if (!frame) frame = requestAnimationFrame(updateDrag);
    });
    list.addEventListener('lostpointercapture', event => {
        if (drag?.id !== event.pointerId) return;
        cancelAnimationFrame(frame);
        frame = 0;
        drag.row.classList.remove('moving');
        drag = null;
    });
})();
