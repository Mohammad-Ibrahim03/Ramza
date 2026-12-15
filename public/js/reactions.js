document.addEventListener('click', async (event) => {
    const button = event.target.closest('[data-reaction]');
    if (!button || button.disabled) return;

    const status = button.parentElement.querySelector('[data-reaction-status]');
    const active = button.getAttribute('aria-pressed') !== 'true';
    const selector = '[data-reaction="' + CSS.escape(button.dataset.reaction) + '"]';
    const copies = [...document.querySelectorAll(selector)];
    const before = copies.map(control => {
        const count = control.querySelector('[data-reaction-count]');
        const snapshot = [control, control.getAttribute('aria-pressed'), count.textContent];
        control.disabled = true;
        control.setAttribute('aria-pressed', String(active));
        count.textContent = Math.max(0, Number(count.textContent.replace(/,/g,'')) + (active ? 1 : -1));
        return snapshot;
    });
    status.textContent = '';
    try {
        const response = await fetch(button.dataset.reaction, {
            method: 'PUT',
            headers: {'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': button.dataset.token},
            body: JSON.stringify({active}),
        });
        if (!response.ok) {
            const message = {401:'Please sign in again.',419:'Session expired. Refresh this page.',
                429:'Too many likes. Please wait a minute.',404:'This content is no longer available.'};
            status.textContent = message[response.status] || 'Could not save. Please try again.';
            throw new Error();
        }
        const result = await response.json();
        if (typeof result.active !== 'boolean' || !Number.isInteger(result.count)) throw new Error();
        document.querySelectorAll(selector).forEach((control) => {
            control.setAttribute('aria-pressed', String(result.active));
            control.querySelector('[data-reaction-count]').textContent = result.count;
        });
    } catch {
        for (const [control, pressed, value] of before) {
            control.setAttribute('aria-pressed', pressed);
            control.querySelector('[data-reaction-count]').textContent = value;
        }
        status.textContent ||= 'Could not save. Please try again.';
    } finally {
        const total = button.closest('.case-story')?.querySelector('[data-story-likes]');
        if (total) total.textContent = button.querySelector('[data-reaction-count]').textContent;
        copies.forEach(control => control.disabled = false);
    }
});
