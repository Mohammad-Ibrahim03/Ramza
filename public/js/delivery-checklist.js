const checklist = document.querySelector('[data-delivery-checklist]');

if (checklist) {
    const input = checklist.closest('form').elements.deliverable;
    const output = checklist.querySelector('[data-delivery-results]');
    const note = checklist.querySelector('[data-delivery-note]');
    const requirements = JSON.parse(checklist.dataset.deliveryChecklist);
    const knownFormats = /\b(pdf|jpe?g|png|zip|svg|webp|mp4|psd|ai|fig|docx?)\b/gi;

    function review() {
        const file = input.files[0];
        const extension = file?.name.split('.').pop()?.toLowerCase().replace('jpeg', 'jpg');
        note.textContent = file
            ? extension === 'zip' ? 'Archive selected. Check its contents against every item before sending.'
                : 'The check compares the file extension only. Confirm the contents before sending.'
            : 'Select a file to check its format against the agreed scope.';
        output.replaceChildren();
        for (const task of requirements) {
            const formats = Array.from(new Set((task.match(knownFormats) ?? []).map((value) => value.toLowerCase().replace('jpeg', 'jpg'))));
            const row = document.createElement('li');
            const scope = document.createElement('span');
            const result = document.createElement('small');
            scope.textContent = task;
            result.textContent = !file ? 'Waiting for a file'
                : extension !== 'zip' && formats.length && !formats.includes(extension)
                    ? 'Check format: mentions ' + formats.join(', ')
                    : extension !== 'zip' && formats.includes(extension)
                        ? 'File extension matches a format mentioned in this item'
                        : 'Confirm this item manually';
            row.append(scope, result);
            output.append(row);
        }
    }

    input.addEventListener('change', review);
    review();
}
