const composer = document.querySelector('[data-chat-send]');
const chatTranscript = document.querySelector('[data-chat-transcript]');
const feedback = document.querySelector('[data-chat-feedback]');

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

    composer.addEventListener('submit', async (event) => {
        event.preventDefault();
        const button = composer.querySelector('button[type="submit"], button');
        if (button.disabled) return;
        const input = composer.elements.body;
        const selectedImage = attachment.files[0];
        const data = new FormData(composer);
        button.disabled = true;
        feedback.hidden = true;

        try {
            const response = await fetch(composer.action, {
                method: 'POST',
                body: data,
                headers: { Accept: 'application/json' },
                redirect: 'error',
            });
            if (!response.ok) {
                const error = await response.json().catch(() => ({}));
                throw new Error(error.errors?.image?.[0] ?? error.errors?.file?.[0] ?? error.errors?.body?.[0] ?? 'Could not send. Please try again.');
            }
            const message = await response.json();
            const nearBottom = chatTranscript.scrollHeight - chatTranscript.scrollTop - chatTranscript.clientHeight < 120;
            chatTranscript.querySelector('[data-chat-empty]')?.remove();

            const bubble = document.createElement('article');
            bubble.className = 'chat-bubble is-sent';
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
            metadata.append(time, status);
            bubble.append(metadata);
            chatTranscript.append(bubble);
            document.querySelector('.chat-thread[aria-current="page"]')?.classList.remove('awaiting-reply');
            chatTranscript.dispatchEvent(new Event('chat:message-added'));
            if (input.value === data.get('body')) input.value = '';
            if (attachment.files[0] === selectedImage) {
                attachment.value = '';
                updatePreview();
            }
            if (nearBottom) chatTranscript.scrollTop = chatTranscript.scrollHeight;
        } catch (error) {
            feedback.textContent = error.message;
            feedback.hidden = false;
        } finally {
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
        const form = dialog?.querySelector('form[action]');
        if (!form || !draft?.requirements) return;
        const title = form.elements.namedItem('title');
        const requirements = form.elements.namedItem('requirements');
        const service = form.elements.namedItem('service_id');
        if (title && !title.value) title.value = draft.title ?? '';
        if (!requirements.value) requirements.value = draft.requirements;
        if (draft.service_id && Array.from(service.options).some((option) => Number(option.value) === draft.service_id)) {
            service.value = String(draft.service_id);
        }
        briefDialog.close();
        dialog.showModal();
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
            const response = await fetch(briefDialog.dataset.briefUrl, {
                headers: { Accept: 'application/json' },
                cache: 'no-store',
            });
            if (!response.ok) throw new Error('Brief unavailable');
            const brief = await response.json();
            for (const section of brief.sections) {
                addBriefSection(section.title, section.evidence, true);
            }
            addBriefSection('Recent client messages', brief.recent, true);
            draft = brief.draft;
            addBriefSection('Questions to confirm with the client', draft?.questions ?? brief.questions);
            if (draft) {
                const estimates = [];
                if (draft.estimated_min_cents !== null) {
                    estimates.push(`Estimated starting price: ${(draft.estimated_min_cents / 100).toFixed(2)} ${draft.currency}. Confirm scope and your final quote.`);
                }
                if (draft.requested_days !== null) estimates.push(`The brief requests ${draft.requested_days} days. Confirm the delivery date.`);
                addBriefSection('Unconfirmed estimates', estimates);
                if (useDraft) useDraft.hidden = !draft.requirements;
            }
            status.textContent = brief.sections.length || brief.recent.length || draft?.requirements
                ? 'Based on the client’s recent messages. Confirm any unclear details before starting.'
                : 'There are no client messages to summarize yet.';
        } catch {
            status.textContent = 'Could not load the brief. Try again.';
        } finally {
            generate.disabled = false;
        }
    });
}
