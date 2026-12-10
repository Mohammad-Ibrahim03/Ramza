document.addEventListener('click', async (event) => {
    const button = event.target.closest('[data-reaction]');
    if (!button || button.disabled) return;

    const status = button.parentElement.querySelector('[data-reaction-status]');
    const active = button.getAttribute('aria-pressed') !== 'true';
    button.disabled = true;
    status.textContent = '';
    try {
        const response = await fetch(button.dataset.reaction, {
            method: 'PUT',
            headers: {'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': button.dataset.token},
            body: JSON.stringify({active}),
        });
        if (!response.ok) throw new Error();
        const result = await response.json();
        document.querySelectorAll('[data-reaction]').forEach((control) => {
            if (control.dataset.reaction !== button.dataset.reaction) return;
            control.setAttribute('aria-pressed', String(result.active));
            control.querySelector('[data-reaction-count]').textContent = result.count;
        });
    } catch {
        status.textContent = 'Could not save. Please try again.';
    } finally {
        button.disabled = false;
    }
});
