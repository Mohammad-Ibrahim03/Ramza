for (const box of document.querySelectorAll('[data-signup-code]')) {
    const form = box.closest('form');
    const email = form.querySelector('input[type=email]');
    const button = box.querySelector('button');
    const status = box.querySelector('[role=status]');
    const input = box.querySelector('input');
    email.addEventListener('input', () => { input.value = ''; });
    button.addEventListener('click', async () => {
        if (!email.reportValidity()) return;
        button.disabled = true;
        status.textContent = 'Sending…';
        try {
            const response = await fetch(box.dataset.signupCode, {
                method: 'POST', headers: {Accept:'application/json'},
                body: new URLSearchParams({_token:form.elements._token.value, email:email.value})
            });
            if (response.status === 429) {
                status.textContent = 'Please wait before requesting another code.';
            } else if (response.status === 204) {
                status.textContent = 'Check your inbox. Your code expires in 10 minutes.';
                input.focus();
            } else {
                status.textContent = 'Could not send a code. Please try again later.';
            }
        } catch {
            status.textContent = 'Could not send a code. Check your connection.';
        } finally {
            button.disabled = false;
        }
    });
}
