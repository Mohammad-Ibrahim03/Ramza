const composer = document.querySelector('[data-chat-send]');
const chatTranscript = document.querySelector('[data-chat-transcript]');
const targetMessage = new URLSearchParams(location.search).get('message');
if (chatTranscript && /^[1-9]\d{0,17}$/.test(targetMessage)) {
    const target = chatTranscript.querySelector('[data-message-id="' + targetMessage + '"]');
    if (target) {
        target.classList.add('notice-message');
        requestAnimationFrame(() => {
            const rect = target.getBoundingClientRect();
            chatTranscript.scrollTop += rect.top - chatTranscript.getBoundingClientRect().top
                - Math.max(0, (chatTranscript.clientHeight - rect.height) / 2);
        });
    }
}
const feedback = document.querySelector('[data-chat-feedback]');

const chatTools = document.getElementById('chat-tools');
const toolsToggle = document.querySelector('.chat-tools-toggle');
function setToolsOpen(open) {
    if (chatTools.hidden !== open) return;
    const atBottom = chatTranscript.scrollHeight - chatTranscript.clientHeight - chatTranscript.scrollTop < 24;
    chatTools.hidden = !open;
    if (!atBottom) return;
    const pin = () => { chatTranscript.scrollTop = chatTranscript.scrollHeight; };
    pin();
    const observer = new ResizeObserver(pin);
    observer.observe(chatTranscript);
    const stop = () => observer.disconnect();
    chatTranscript.addEventListener('wheel', stop, { once:true, passive:true });
    chatTranscript.addEventListener('touchstart', stop, { once:true, passive:true });
    setTimeout(() => {
        stop();
        chatTranscript.removeEventListener('wheel', stop);
        chatTranscript.removeEventListener('touchstart', stop);
    }, 320);
}
function openChatTools(id = '') {
    const panel = id && document.getElementById(id);
    setToolsOpen(true);
    toolsToggle.setAttribute('aria-expanded', 'true');
    chatTools.querySelector('[data-tools-back]').hidden = !panel;
    chatTools.querySelector('[data-tools-label]').hidden = !!panel;
    chatTools.querySelector('[data-tools-list]').hidden = !!panel;
    chatTools.querySelectorAll('.chat-tools-content > section').forEach(section => {
        section.hidden = section !== panel;
    });
    chatTools.querySelector('.chat-tools-content').scrollTop = 0;
    (panel || chatTools).querySelector(panel ? 'h2' : '[data-tool]').focus({ preventScroll: true });
}
if (chatTools && toolsToggle) {
    const close = () => {
        setToolsOpen(false);
        toolsToggle.setAttribute('aria-expanded', 'false');
        toolsToggle.focus({ preventScroll: true });
    };
    toolsToggle.addEventListener('click', () => chatTools.hidden ? openChatTools() : close());
    chatTools.querySelector('.chat-tools-close').addEventListener('click', close);
    chatTools.querySelector('[data-tools-back]').addEventListener('click', () => openChatTools());
    chatTools.querySelectorAll('[data-tool]').forEach(button =>
        button.addEventListener('click', () => openChatTools(button.dataset.tool)));
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && !chatTools.hidden && !document.querySelector('dialog[open]')) close();
    });
    if (chatTools.dataset.initialTool) openChatTools(chatTools.dataset.initialTool);
}

const startForm = document.querySelector('[data-project-start]');
if (startForm && chatTranscript) {
    let selected;
    const layered = typeof startForm.showPopover === 'function';
    if (layered) startForm.popover = 'manual';
    else document.body.append(startForm);

    function positionStart() {
        if (!selected) return;
        const box = selected.getBoundingClientRect();
        const trigger = selected.querySelector('.chat-project-menu').getBoundingClientRect();
        const { width, height } = startForm.getBoundingClientRect();
        const left = Math.max(8, Math.min(trigger.right - width, window.innerWidth - width - 8));
        const above = box.top - height - 8;
        const top = above >= 8 ? above : box.bottom + 8;
        if (top + height > window.innerHeight - 8) {
            toggleStart(null);
            return;
        }
        startForm.style.left = left + 'px';
        startForm.style.top = top + 'px';
    }

    function toggleStart(bubble) {
        selected?.querySelector('.chat-project-menu')?.setAttribute('aria-expanded', 'false');
        selected = selected === bubble ? null : bubble;
        if (!selected) {
            if (layered) startForm.hidePopover();
            startForm.hidden = true;
            return;
        }
        selected.querySelector('.chat-project-menu').setAttribute('aria-expanded', 'true');
        startForm.elements.message_id.value = selected.dataset.messageId;
        startForm.hidden = false;
        if (layered && !startForm.matches(':popover-open')) startForm.showPopover();
        positionStart();
        if (selected) startForm.querySelector('button').focus({ preventScroll: true });
    }
    window.addEventListener('resize', positionStart);
    window.addEventListener('scroll', () => {
        if (!selected) return;
        const bounds = chatTranscript.getBoundingClientRect();
        const trigger = selected.querySelector('.chat-project-menu').getBoundingClientRect();
        if (trigger.bottom < bounds.top || trigger.top > bounds.bottom) toggleStart(null);
        else positionStart();
    }, { capture: true, passive: true });
    document.addEventListener('click', event => {
        if (startForm.contains(event.target)) return;
        const bubble = event.target.closest('[data-startable]');
        if (bubble && !event.target.closest('a') && (event.target.closest('.chat-project-menu') || !window.getSelection()?.toString())) {
            toggleStart(bubble);
        } else if (selected) toggleStart(null);
    });
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && selected) {
            selected.querySelector('.chat-project-menu').focus({ preventScroll: true });
            toggleStart(null);

        }
    });
}

if (composer && chatTranscript && feedback) {
    const attachment = composer.elements.image;
    const preview = composer.querySelector('[data-chat-image-preview]');
    const previewImage = preview.querySelector('img');
    let previewUrl;

    function updatePreview() {
        if (previewUrl) URL.revokeObjectURL(previewUrl);
        const file = attachment.files[0];
        previewUrl = file ? URL.createObjectURL(file) : null;
        preview.hidden = !previewUrl;
        if (previewUrl) previewImage.src = previewUrl;
        else previewImage.removeAttribute('src');
    }

    attachment.addEventListener('change', updatePreview);
    preview.querySelector('[data-remove-chat-image]').addEventListener('click', () => {
        attachment.value = '';
        updatePreview();
        attachment.focus();
    });

    function appendMessage(message, historical = false) {
        if (chatTranscript.querySelector("[data-message-id='" + message.id + "']")) return;
        const nearBottom = !historical && chatTranscript.scrollHeight - chatTranscript.scrollTop - chatTranscript.clientHeight < 120;
        chatTranscript.querySelector('[data-chat-empty]')?.remove();

        const bubble = document.createElement('article');
        bubble.className = message.sent ? 'chat-bubble is-sent' : 'chat-bubble';
        bubble.dataset.messageId = message.id;
        bubble.dataset.time = Date.parse(message.timestamp) / 1000;
        bubble.dataset.messageDate = message.date;
        if (startForm && !message.sent && ['general', 'new', null].includes(message.scope ?? null) && BigInt(message.id) > BigInt(startForm.dataset.after)) {
            bubble.dataset.startable = '';

        }
        if (message.image_url) {
            const link = document.createElement('a');
            link.className = 'chat-image';
            link.href = message.image_url;
            link.target = '_blank';
            link.rel = 'noopener';
            const image = document.createElement('img');
            image.src = message.image_url;
            image.alt = 'Attached image';
            if (nearBottom) image.addEventListener('load', () => {
                if (chatTranscript.lastElementChild === bubble) chatTranscript.scrollTop = chatTranscript.scrollHeight;
            }, { once: true });
            link.append(image);
            bubble.append(link);
        }
        if (message.body) {
            const body = document.createElement('p');
            body.className = 'message';
            body.textContent = message.body;
            bubble.append(body);
        }
        const metadata = document.createElement('div');
        metadata.className = 'chat-bubble-meta';
        const time = document.createElement('time');
        time.dateTime = message.timestamp;
        time.dataset.localTime = 'time';
        time.textContent = message.time;
        const status = document.createElement('span');
        status.className = 'sent-check';
        status.setAttribute('role', 'img');
        status.setAttribute('aria-label', 'Sent');
        status.title = 'Sent';
        status.textContent = String.fromCharCode(10003);
        metadata.append(time);
        if (bubble.hasAttribute('data-startable')) {
            const menu = document.createElement('button');
            menu.type = 'button';
            menu.className = 'chat-project-menu';
            menu.title = 'Start project from here';
            menu.setAttribute('aria-label', menu.title);
            menu.setAttribute('aria-expanded', 'false');
            menu.textContent = '\u2022\u2022\u2022';
            metadata.append(menu);
        }
        if (message.sent) metadata.append(status);
        bubble.append(metadata);
        const next = Array.from(chatTranscript.querySelectorAll('[data-message-id]'))
            .find(item => Number(item.dataset.time) > Number(bubble.dataset.time)
                || (item.dataset.time === bubble.dataset.time && BigInt(item.dataset.messageId) > BigInt(message.id)));
        let anchor = next ?? null;
        if (next && next.dataset.messageDate !== message.date && next.previousElementSibling?.classList.contains('chat-day')) {
            anchor = next.previousElementSibling;
        }
        const previous = anchor ? anchor.previousElementSibling : chatTranscript.lastElementChild;
        if (next?.dataset.messageDate !== message.date && previous?.dataset.messageDate !== message.date) {
            const day = document.createElement('div');
            day.className = 'chat-day';
            const date = document.createElement('time');
            date.dateTime = message.date;
            date.textContent = message.day;
            day.append(date);
            chatTranscript.insertBefore(day, anchor);
        }
        chatTranscript.insertBefore(bubble, anchor);
        if (nearBottom) chatTranscript.scrollTop = chatTranscript.scrollHeight;
        if (historical) return;
        if (message.sent) document.querySelector('.chat-thread[aria-current="page"]')?.classList.remove('awaiting-reply');
        chatTranscript.dispatchEvent(new Event('chat:message-added'));
        document.dispatchEvent(new CustomEvent('ramza:thread-message', { detail: message }));
    }

    let cursor = chatTranscript.querySelector('[data-message-id]:last-child')?.dataset.messageId ?? '0';
    let pollTimer;
    let polling = false;

    function scheduleUpdates(delay = 4000) {
        clearTimeout(pollTimer);
        if (chatTranscript.dataset.updatesUrl && !document.hidden) {
            pollTimer = setTimeout(checkUpdates, delay);
        }
    }

    async function checkUpdates() {
        if (polling || document.hidden) return;
        polling = true;
        let delay = 4000;
        try {
            const url = new URL(chatTranscript.dataset.updatesUrl);
            url.searchParams.set('after', cursor);
            const response = await fetch(url, {
                headers: { Accept: 'application/json' },
                cache: 'no-store',
                signal: AbortSignal.timeout(10000),
            });
            if ([401, 403, 404].includes(response.status)) {
                delete chatTranscript.dataset.updatesUrl;
                return;
            }
            if (!response.ok) {
                delay = 15000;
                return;
            }
            const { messages } = await response.json();
            for (const message of messages) {
                appendMessage(message);
                cursor = message.id;
            }
            if (messages.length === 50) delay = 250;
        } catch {
            delay = 15000;
        } finally {
            polling = false;
            scheduleUpdates(delay);
        }
    }

    const olderLink = chatTranscript.querySelector('[data-older-messages]');
    if (chatTranscript.dataset.updatesUrl) chatTranscript.scrollTop = chatTranscript.scrollHeight;

    if (olderLink && chatTranscript.dataset.updatesUrl) {
        const control = olderLink.parentElement;
        const observer = 'IntersectionObserver' in window
            ? new IntersectionObserver(([entry]) => {
                if (entry.isIntersecting) loadOlder();
            }, {root: chatTranscript, rootMargin: navigator.connection?.saveData ? '64px 0px 0px' : '420px 0px 0px'})
            : null;
        let loadingOlder = false;

        async function loadOlder() {
            const first = chatTranscript.querySelector('[data-message-id]');
            if (!first || loadingOlder || document.hidden) return;
            loadingOlder = true;
            observer?.disconnect();
            olderLink.textContent = 'Loading older messages…';
            chatTranscript.setAttribute('aria-busy', 'true');

            try {
                const url = new URL(chatTranscript.dataset.updatesUrl);
                url.searchParams.set('before', first.dataset.messageId);
                const response = await fetch(url, {
                    headers: {Accept: 'application/json'},
                    cache: 'no-store',
                    signal: AbortSignal.timeout(10000),
                });
                if (!response.ok) throw new Error();
                const {messages, has_more: hasMore} = await response.json();
                const offset = first.getBoundingClientRect().top;
                for (const message of messages) appendMessage(message, true);
                if (!hasMore) control.remove();
                chatTranscript.scrollTop += first.getBoundingClientRect().top - offset;
                document.dispatchEvent(new CustomEvent('ramza:localize-times', {detail: chatTranscript}));
                olderLink.textContent = 'Load older messages';
                if (hasMore) observer?.observe(olderLink);
            } catch {
                olderLink.textContent = 'Retry loading older messages';
            } finally {
                loadingOlder = false;
                chatTranscript.removeAttribute('aria-busy');
            }
        }

        olderLink.addEventListener('click', event => {
            if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
            event.preventDefault();
            loadOlder();
        });
        observer?.observe(olderLink);
    }

    document.addEventListener('visibilitychange', () => scheduleUpdates(0));
    scheduleUpdates();

    composer.addEventListener('submit', async (event) => {
        event.preventDefault();
        const button = composer.querySelector('button[type="submit"], button');
        if (button.disabled) return;
        const input = composer.elements.body;
        const selectedImage = attachment.files[0];
        const data = new FormData(composer);
        if (!selectedImage) data.delete(attachment.name);
        button.disabled = true;
        button.classList.add('request-pending');
        composer.setAttribute('aria-busy','true');
        feedback.hidden = true;

        try {
            const response = await fetch(composer.action, {
                method: 'POST',
                body: selectedImage ? data : new URLSearchParams(data),
                headers: { Accept: 'application/json' },
                redirect: 'error',
            });
            if (!response.ok) {
                const error = await response.json().catch(() => ({}));
                if ([401, 419].includes(response.status)) {
                    throw new Error('Session expired. Sign in again in another tab, then reload before sending. Copy your draft first.');
                }
                throw new Error(error.errors?.scope?.[0] ?? error.errors?.image?.[0] ?? error.errors?.file?.[0] ?? error.errors?.body?.[0] ?? 'Could not send. Please try again.');
            }
            const message = await response.json();
            appendMessage(message);
            scheduleUpdates(0);
            if (input.value === data.get('body')) {
                input.value = '';
                input.dispatchEvent(new Event('input', { bubbles: true }));
                input.rows = 1;
            }
            if (attachment.files[0] === selectedImage) {
                attachment.value = '';
                updatePreview();
            }
        } catch (error) {
            feedback.textContent = error.message;
            feedback.hidden = false;
        } finally {
            composer.removeAttribute('aria-busy');
            button.classList.remove('request-pending');
            button.disabled = false;
        }
    });
}


const briefDialog = document.querySelector('[data-brief-url]');
if (briefDialog) {
    const generate = briefDialog.querySelector('[data-brief-generate]');
    const status = briefDialog.querySelector('[data-brief-status]');
    const result = briefDialog.querySelector('[data-brief-result]');
    const useDraft = briefDialog.querySelector('[data-brief-draft]');
    let draft;
    useDraft?.addEventListener('click', () => {
        const dialog = document.getElementById('chat-proposal');
        const form = dialog?.querySelector('[data-proposal-form]');
        if (!form || !draft?.requirements) return;
        const title = form.elements.namedItem('title');
        const requirements = form.elements.namedItem('requirements');
        const service = form.elements.namedItem('service_id');
        if (requirements.value.trim() && requirements.value !== draft.requirements &&
            !window.confirm('Replace the current proposal requirements with the brief?')) return;
        if (form.elements.scope) form.elements.scope.value = 'new';
        title.value = draft.title || title.value;
        requirements.value = draft.requirements;
        if (draft.service_id && Array.from(service.options).some((option) => Number(option.value) === draft.service_id)) {
            service.value = String(draft.service_id);
            service.dispatchEvent(new Event('change', { bubbles: true }));
        }
        requirements.dispatchEvent(new Event('input', { bubbles: true }));
        briefDialog.close();
        openChatTools('chat-proposal');
    });

    function addBriefSection(title, items, quotations = false) {
        if (!items.length) return;
        const heading = document.createElement('h3');
        heading.textContent = title;
        const list = document.createElement('ul');
        for (const item of items) {
            const row = document.createElement('li');
            row.dir = 'auto';
            row.textContent = quotations ? '“' + item + '”' : item;
            list.append(row);
        }
        result.append(heading, list);
    }

    generate.addEventListener('click', async () => {
        generate.disabled = true;
        status.textContent = 'Reading the client’s latest messages…';
        result.replaceChildren();
        if (useDraft) useDraft.hidden = true;

        try {
            const url = new URL(briefDialog.dataset.briefUrl);
            briefDialog.querySelectorAll('[data-brief-include]:checked').forEach(input => {
                url.searchParams.append('include[]', input.value);
            });
            const response = await fetch(url, {
                headers: { Accept: 'application/json' },
                cache: 'no-store',
            });
            if (!response.ok) throw new Error('Brief unavailable');
            const brief = await response.json();
            const generated = brief.source === 'gemini';
            for (const section of brief.sections) {
                addBriefSection(section.title, section.evidence, !generated);
            }
            addBriefSection('Recent client messages', brief.recent, true);
            draft = brief.draft;
            addBriefSection('Questions to confirm with the client', draft?.questions ?? brief.questions);
            if (useDraft) useDraft.hidden = !draft?.requirements;
            status.textContent = brief.sections.length || brief.recent.length || draft?.requirements
                ? generated
                    ? 'Summarized by Gemini from the client’s recent messages. Confirm any unclear details before starting.'
                    : draft?.requirements
                        ? 'AI summary unavailable. Review these excerpts before copying them into a proposal.'
                        : 'AI summary unavailable. Try again or enter the requirements manually in Create proposal.'
                : 'There are no client messages to summarize yet.';
            if (brief.aiRemaining === 0 && !generated) {
                status.textContent = 'Daily AI limit reached. You can still review client messages and draft a proposal manually.';
            } else if (Number.isInteger(brief.aiRemaining)) {
                status.textContent += ' You have ' + brief.aiRemaining + ' AI ' + (brief.aiRemaining === 1 ? 'brief' : 'briefs') + ' left today.';
            }
        } catch {
            status.textContent = 'Could not load the brief. Try again.';
        } finally {
            generate.disabled = false;
        }
    });
}
