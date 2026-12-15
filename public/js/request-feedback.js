(() => {
    const pending = new Set();
    const finish = form => {
        pending.delete(form);
        form.classList.remove('request-pending');
        form.removeAttribute('aria-busy');
        form.querySelectorAll('.request-pending').forEach(button => button.classList.remove('request-pending'));
    };
    window.addEventListener('submit', event => {
        const form = event.target;
        if (form.method === 'dialog' || form.target === '_blank') return;
        if (pending.has(form)) { event.preventDefault(); return; }
        const button = event.submitter || form.querySelector('button[type=submit],button:not([type])');
        if (event.defaultPrevented) return;
        pending.add(form);
        form.setAttribute('aria-busy', 'true');
        (button || form).classList.add('request-pending');
        setTimeout(() => finish(form), 60000);
    });
    window.addEventListener('pageshow', () => pending.forEach(finish));
})();
