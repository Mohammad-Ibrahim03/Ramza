const checklist = document.querySelector('[data-delivery-checklist]');

if (checklist) {
    const input = document.querySelector('input[name="deliverable"]');
    const output = checklist.querySelector('[data-delivery-results]');
    const note = checklist.querySelector('[data-delivery-note]');
    const requirements = JSON.parse(checklist.dataset.deliveryChecklist);
    const knownFormats = /\b(pdf|jpe?g|png|zip|svg|webp|mp4|psd|fig|docx?|glb|gltf|obj|fbx|blend|wav|mp3|srt|mov|webm|eps|pptx|xlsx|txt|tiff?)\b/g;
    const normalize = value => value.toLowerCase().replace(/^jpeg$/, 'jpg');
    const extension = name => normalize(name.split('.').pop());

    // Read only ZIP central directory names. Never decompress the uploaded files.
    async function archiveFormats(file) {
        if (file.size > 20 * 1024 * 1024) throw Error();
        const data = new DataView(await file.arrayBuffer());
        let end = data.byteLength - 22;
        const min = Math.max(0, end - 65535);
        while (end >= min && data.getUint32(end,true) !== 0x06054b50) end--;
        if (end < min) throw Error();
        const count = data.getUint16(end+10,true);
        let offset = data.getUint32(end+16,true);
        if (!count || count > 500) throw Error();
        const decoder = new TextDecoder();
        const found = new Set(['zip']);
        for(let i=0;i<count;i++) {
            if(offset >= end || data.getUint32(offset,true)!==0x02014b50) throw Error();
            const size = data.getUint16(offset+28,true);
            const name = decoder.decode(new Uint8Array(data.buffer,offset+46,size));
            if(!name.endsWith('/') && name.includes('.')) found.add(extension(name));
            offset += 46 + size + data.getUint16(offset+30,true) + data.getUint16(offset+32,true);
        }
        return found;
    }

    async function review() {
        const file = input.files[0];
        let found;
        note.textContent = file ? 'Checking file names…' : 'Select a file to check its format against the agreed scope.';
        if(file) {
            try {
                found = extension(file.name)==='zip' ? await archiveFormats(file) : new Set([extension(file.name)]);
            } catch { found = null }
            if(input.files[0] !== file) return;
            note.textContent = found ? 'File extensions only. Review the content yourself before delivery.' : 'Could not read this ZIP. Check the archive before submitting.';
        }
        output.replaceChildren();
        for (const task of requirements) {
            const formats = [...new Set((task.toLowerCase().match(knownFormats) ?? []).map(normalize))];
            const missing = formats.filter(format=>!found?.has(format));
            const row = document.createElement('li');
            const scope = document.createElement('span');
            const result = document.createElement('small');
            scope.textContent = task;
            result.textContent = !file ? 'Waiting for a file'
                : !found || !formats.length ? 'Confirm this item manually'
                : missing.length ? 'Not found: '+missing.join(', ')
                : 'Formats found: '+formats.join(', ');
            row.classList.toggle('match', Boolean(found && formats.length && !missing.length));
            row.append(scope, result);
            output.append(row);
        }
    }
    input.addEventListener('change', review);
    review();
}

const submitDelivery = document.querySelector('[data-submit-delivery]');
if (submitDelivery) {
    const form = submitDelivery.form;
    const dialog = form.querySelector('[data-delivery-progress]');
    const bar = dialog.querySelector('progress');
    const stage = dialog.querySelector('h2');
    const help = dialog.querySelector('p');
    const close = dialog.querySelector('button');
    const stateUrl = submitDelivery.dataset.statusUrl;
    const fields = form.querySelector('[data-delivery-fields]');
    const summary = form.querySelector('[data-pending-delivery]');
    const inlineStage = summary.querySelector('[data-inline-stage]');
    const badge = document.querySelector('[data-delivery-badge]');
    function showPending(active) {
        fields.hidden = fields.disabled = active;
        summary.hidden = !active;
        if (checklist) checklist.hidden = active;
        if (badge) badge.textContent = active ? 'Delivery in progress' : 'Waiting for delivery';
    }
    let uploading = false, pending = false, timer, animation;
    let value = 0, started, duration;

    function display(percent, label) {
        value = Math.max(value, Math.round(percent));
        bar.value = value;
        inlineStage.textContent = label + ' · ' + value + '%';
        stage.textContent = label + ' · ' + value + '%';
    }
    function checking() {
        const t = Math.min(1, (Date.now() / 1000 - started) / duration);
        display(20 + 76 * (1 - Math.cos(Math.PI * Math.max(0, t))) / 2, 'Checking files');
    }
    function end(success, message) {
        clearTimeout(timer);
        clearInterval(animation);
        pending = uploading = false;
        close.hidden = false;
        close.textContent = success ? 'View project' : 'Close';
        submitDelivery.disabled = success;
        submitDelivery.textContent = success ? 'View delivery' : 'Submit delivery';
        help.textContent = message;
        bar.hidden = !success;
        if (success) {
            display(100, 'Delivery complete');
            if (!dialog.open) location.reload();
        } else {
            showPending(false);
            stage.textContent = 'Delivery not confirmed';
            if (!dialog.open) submitDelivery.textContent = 'Check delivery and retry';
        }
    }
    function background() {
        pending = true;
        uploading = false;
        close.textContent = 'Hide';
        close.hidden = false;
        showPending(true);
        help.textContent = 'Estimated progress. You can hide this window and keep browsing. We’ll notify you when the check finishes.';
        display(18, 'Upload received');
        poll();
    }
    async function poll() {
        try {
            const response = await fetch(stateUrl, {headers:{Accept:'application/json'},cache:'no-store',signal:AbortSignal.timeout(10000)});
            if (!response.ok) throw new Error();
            const state = await response.json();
            clearInterval(animation);
            if (state.stage === 'done') return end(true, 'Your files passed the checks and the client has been notified.');
            if (state.stage === 'failed') return end(false, 'The delivery could not be verified. Check your files before trying again.');
            if (state.stage === 'idle') return end(false, 'Refresh the project to check its status before retrying.');
            if (state.stage === 'queued') {
                display(18, 'Waiting for a security check');
                help.textContent = 'Your upload is in the queue. No need to send it again. You can hide this window and keep browsing.';
            }
            if (state.stage === 'checking') {
                help.textContent = 'Progress is estimated. You can keep browsing. We’ll notify you when the check finishes.';
                started = state.started;
                duration = state.estimate;
                checking();
                animation = setInterval(checking, 250);
            }
            if (state.stage === 'saving') {
                help.textContent = 'Security checks passed. We’re saving your delivery.';
                display(98, 'Saving delivery');
            }
        } catch {
            help.textContent = 'Waiting for a status update. You can hide this window and check your notifications.';
        }
        timer = setTimeout(poll, dialog.open ? 1800 : 5000);
    }
    close.addEventListener('click', () => {
        if (value === 100) location.reload();
        else dialog.close();
    });
    dialog.addEventListener('cancel', event => event.preventDefault());
    form.addEventListener('submit', event => {
        if (event.defaultPrevented || !dialog.showModal) return;
        event.preventDefault();
        if (pending || uploading) return;
        uploading = true;
        submitDelivery.disabled = true;
        close.hidden = true;
        bar.hidden = false;
        value = 0;
        display(0, 'Uploading files');
        help.textContent = 'Keep this page open while the files upload.';
        dialog.showModal();
        const xhr = new XMLHttpRequest();
        xhr.open('POST', form.action);
        xhr.setRequestHeader('Accept', 'application/json');
        xhr.responseType = 'json';
        xhr.timeout = 270000;
        xhr.upload.onprogress = e => {
            if (e.lengthComputable && e.total) display(15 * e.loaded / e.total, 'Uploading files');
        };
        xhr.onloadend = () => {
            if (xhr.status === 409) {
                location.reload();
                return;
            }
            if (xhr.status === 202 && xhr.response?.queued) return background();
            if (xhr.status === 200 && xhr.response?.delivered) return end(true, 'Delivery confirmed.');
            const message = Object.values(xhr.response?.errors || {}).flat()[0];
            end(false, message || ({
                413: 'The upload is too large. Choose a smaller file.',
                419: 'Your session expired. Refresh the page and sign in again.',
                429: 'The server is busy. Wait before trying again.',
            }[xhr.status] || 'Check the project status before trying again. Your delivery may still be processing.'));
        };
        xhr.send(new FormData(form));
    });
    summary.querySelector('[data-view-delivery]').addEventListener('click', event => {
        if (!pending) return;
        event.preventDefault();
        dialog.showModal();
    });
    if (['queued','checking','saving'].includes(submitDelivery.dataset.stage)) background();
    window.addEventListener('pageshow', event => {
        if (event.persisted) location.reload();
    });
}
