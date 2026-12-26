(() => {
    const panel = document.querySelector('[data-search-brief-url]');
    const search = document.getElementById('talent-search');
    if (!panel || !search) return;

    const opener = document.querySelector('[data-search-brief-open]');
    const header = document.querySelector('.site-header');
    const close = panel.querySelector('[data-search-brief-close]');
    const form = panel.querySelector('[data-search-brief-form]');
    const message = form.elements.namedItem('message');
    const brief = form.elements.namedItem('brief');
    const transcript = panel.querySelector('[data-brief-log]');
    const compose = panel.querySelector('[data-brief-compose]');
    const result = panel.querySelector('[data-brief-result]');
    const status = panel.querySelector('[data-brief-status]');
    const send = panel.querySelector('[data-brief-next]');
    const skip = panel.querySelector('[data-brief-skip]');
    const use = panel.querySelector('[data-brief-use]');
    let description;
    let questions = [];
    let answers = [];
    let pending;

    const key = 'ramza:forms:' + document.querySelector('script[data-session]').dataset.session + ':review-panel';
    window.addEventListener('pagehide', () => {
        try {
            if (panel.hidden) sessionStorage.removeItem(key);
            else sessionStorage.setItem(key, JSON.stringify({message:message.value, brief:brief.value, ready:!result.hidden, description, questions, answers, pending, log:[...transcript.children].slice(1).map(el=>[el.textContent,el.classList.contains("is-user")])}));
        } catch {}
    });
    try {
        const draft = JSON.parse(sessionStorage.getItem(key));
        sessionStorage.removeItem(key);
        if (draft && performance.getEntriesByType('navigation')[0]?.type === 'reload') {
            message.value = draft.message;
            brief.value = draft.brief;
            result.hidden = !draft.ready;
            compose.hidden = draft.ready;
            description = draft.description;
            questions = draft.questions ?? [];
            answers = draft.answers ?? [];
            pending = draft.pending;
            for (const entry of draft.log ?? []) append(...entry);
            send.hidden = draft.ready;
            use.hidden = !draft.ready;
            message.required = !draft.ready && !questions.length;
            message.maxLength = questions.length ? 350 : 1800;
            skip.hidden = draft.ready || !questions.length || Boolean(pending);
            if (pending) {
                message.disabled = true;
                send.title = 'Retry';
                send.setAttribute('aria-label', 'Retry');
                status.textContent = 'Request paused. Select Retry to continue.';
            }
            setOpen(true);
        }
    } catch {}

    function alignPanel() {
        if (!panel.hidden) {
            const bottom = Math.max(0, header?.getBoundingClientRect().bottom ?? 0);
            panel.style.setProperty('--brief-chat-top', `${bottom}px`);
        }
    }

    function append(text, fromUser = false) {
        const entry = document.createElement('p');
        entry.className = 'talent-brief-message' + (fromUser ? ' is-user' : '');
        entry.dir = 'auto';
        entry.textContent = text;
        transcript.append(entry);
        transcript.scrollTop = transcript.scrollHeight;
    }

    function setOpen(open) {
        panel.hidden = !open;
        opener.setAttribute('aria-expanded', String(open));
        alignPanel();
        if (open && !description && !message.value) {
            message.value = search.elements.namedItem('description').value.slice(0, 1800);
        }
        if (open) (result.hidden ? message : brief).focus({ preventScroll: true });
        else opener.focus({ preventScroll: true });
    }

    async function ask() {
        send.disabled = true;
        skip.hidden = true;
        message.disabled = true;
        status.textContent = 'Reviewing your project…';
        try {
            const response = await fetch(panel.dataset.searchBriefUrl, {
                method: 'POST',
                headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': form.elements.namedItem('_token').value },
                body: JSON.stringify(pending),
            });
            if (response.status === 429) {
                status.textContent = 'Too many requests. Wait a minute and retry.';
                return;
            }
            if (!response.ok) throw new Error();
            const review = await response.json();
            pending = undefined;
            status.textContent = '';
            if (review.status === 'out_of_scope' || review.status === 'needs_context') {
                append(review.status === 'needs_context'
                    ? 'Hi! Tell me what you want to create, for example a logo for your bakery or a short product video.'
                    : 'I can help prepare a brief for creative work on RAMZA. Tell me what creative work you need.');
                description = undefined;
                questions = [];
                answers = [];
                message.maxLength = 1800;
                message.required = true;
            } else if (review.status === 'questions') {
                questions = review.questions;
                message.maxLength = 350;
                message.required = false;
                if (review.source === 'manual') append('AI is unavailable. I’ll guide you through the standard brief questions.');
                append(questions[0]);
                skip.hidden = false;
            } else if (review.status === 'ready') {
                append(review.source === 'gemini'
                    ? 'Here’s your search brief. You can edit it before finding talent.'
                    : 'Here’s a brief assembled from your notes. You can edit it before searching.');
                brief.value = review.brief;
                result.hidden = false;
                compose.hidden = true;
                message.required = false;
                send.hidden = true;
                use.hidden = false;
            }
        } catch {
            status.textContent = 'Could not review your request. Try again.';
        } finally {
            send.disabled = false;
            message.disabled = Boolean(pending);
            send.title = pending ? 'Retry' : 'Send';
            send.setAttribute('aria-label', send.title);
            if (!panel.hidden) (pending ? send : result.hidden ? message : brief).focus({ preventScroll: true });
        }
    }

    function sendMessage(value) {
        if (pending || !result.hidden) return;
        message.value = '';
        if (value) append(value, true);
        if (description && /^(?:(?:hi|hey|hello|مرحبا|مرحبًا|هلا|أهلا|السلام عليكم)[\s\p{P}\p{S}]*)+$/iu.test(value)) {
            append('Add a detail about your project, or choose Skip if you’re unsure.');
            message.focus();
            return;
        }
        if (!description) {
            description = value;
            pending = { description };
        } else {
            answers.push({ question: questions[answers.length], answer: value });
            if (answers.length < questions.length) {
                append(questions[answers.length]);
                message.focus();
                return;
            }
            pending = { description, clarifications: answers };
        }
        ask();
    }

    opener.addEventListener('click', () => setOpen(true));
    window.addEventListener('scroll', alignPanel, { passive: true });
    if (header) new ResizeObserver(alignPanel).observe(header);
    close.addEventListener('click', () => setOpen(false));
    form.addEventListener('submit', (event) => {
        event.preventDefault();
        if (send.disabled) return;
        if (pending) ask();
        else if (message.value.trim()) sendMessage(message.value.trim());
    });
    skip.addEventListener('click', () => sendMessage(''));
    use.addEventListener('click', () => {
        if (!brief.value.trim()) {
            brief.focus();
            return;
        }
        search.elements.namedItem('description').value = brief.value.trim();
        search.elements.namedItem('sort').value = 'rank';
        search.requestSubmit();
    });
})();
