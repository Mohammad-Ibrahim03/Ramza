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
