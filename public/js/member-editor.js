(() => {
    const form = document.getElementById('member-editor');
    const menu = form.querySelector('.edit-menu');
    const buttons = [...menu.querySelectorAll('button')];
    const panels = buttons.map(button => document.getElementById(button.getAttribute('aria-controls')));
    const session = document.querySelector('script[src*="form-drafts.js"]')?.dataset.session;
    const reload = performance.getEntriesByType('navigation')[0]?.type === 'reload';
    const saved = history.state?.memberEditor;
    const draft = reload && session && saved?.session === session ? saved : {session};
    const notice = form.querySelector('[role="status"]');
    function remember() {
        try {
            history.replaceState({...history.state, memberEditor: draft}, '');
        } catch {
            notice.textContent = 'Keep this tab open. Your browser could not save the photo draft.';
        }
    }
    function show(panel) {
        draft.panel = panel.id;
        remember();
        panels.forEach((item, i) => {
            item.hidden = item !== panel;
            buttons[i].setAttribute('aria-expanded', String(item === panel));
        });
    }
    buttons.forEach((button, i) => button.addEventListener('click', () => show(panels[i])));
    const errors = JSON.parse(document.currentScript.dataset.errors);
    const failed = panels.find(panel => [...panel.querySelectorAll('[name]')].some(field => errors.includes(field.name)));
    show(failed || panels.find(item => item.id === draft.panel) || panels[0]);
    menu.hidden = false;
    if (draft.dirty) notice.textContent = 'You have unsaved changes.';
    if (!failed && draft.scroll) window.addEventListener('load', () => window.scrollTo(0, draft.scroll), {once:true});
    function discard() {
        window.removeEventListener('pagehide', savePosition);
        history.replaceState({...history.state, memberEditor:null}, '');
    }
    function savePosition() {
        draft.scroll = window.scrollY;
        remember();
    }
    window.addEventListener('pagehide', savePosition);
    form.querySelector('.editor-save a').addEventListener('click', () => {
        form.reset();
        discard();
    });
    form.addEventListener('submit', discard);
    const fields = form.elements;
    const sync = () => {
        const name = (fields.company_name || fields.full_name).value.trim();
        form.querySelector('[data-preview-name]').textContent = name;
        form.querySelectorAll('[data-picture="avatar"] span').forEach(el => el.textContent = Array.from(name)[0] || '');
        form.querySelector('[data-preview-meta]').textContent = [
            fields.member_slug.value && '@' + fields.member_slug.value, fields.city.value
        ].filter(Boolean).join(' · ');
        form.querySelector('[data-preview-about]').textContent = fields.about.value;
        form.querySelector('#bio-count').textContent = fields.about.value.length + ' / ' + fields.about.maxLength;
        if (fields.brand) form.querySelectorAll('[data-picture="cover"]').forEach(el => el.dataset.brand = fields.brand.value);
    };
    sync();
    form.querySelectorAll('#edit-links input[type=url]').forEach(input => {
        const row = document.createElement('div');
        row.className = 'editor-link';
        input.parentElement.before(row);
        const clear = document.createElement('button');
        clear.type = 'button';
        clear.className = 'btn btn-outline-danger';
        clear.textContent = 'Remove';
        clear.setAttribute('aria-label', 'Remove ' + input.parentElement.textContent.trim());
        row.append(input.parentElement, clear);
        clear.addEventListener('click', () => {
            input.value = '';
            input.dispatchEvent(new Event('input', { bubbles: true }));
            input.focus();
        });
    });
    form.addEventListener('input', () => {
        sync();
        draft.dirty = true;
        notice.textContent = 'You have unsaved changes.';
    });
    for (const key of ['avatar', 'cover']) {
        const input = fields[key], remove = fields['remove_' + key];
        const images = [...form.querySelectorAll('[data-picture="' + key + '"] img')];
        const original = images[0]?.getAttribute('src');
        const removeText = remove?.closest('label').querySelector('span');
        if (input && draft[key] instanceof File) {
            const transfer = new DataTransfer();
            transfer.items.add(draft[key]);
            input.files = transfer.files;
        }
        let url;
        function refresh(event) {
            if (event.target === remove && input) input.value = '';
            if (event.target === input && remove) remove.checked = false;
            if (url) URL.revokeObjectURL(url);
            const file = input?.files[0];
            if (removeText) removeText.textContent = remove.checked ? 'Undo removal' : 'Remove';
            if (event.target) {
                draft[key] = file;
                remember();
            }
            url = file && /^image\/(jpeg|png|webp)$/.test(file.type) ? URL.createObjectURL(file) : null;
            const src = remove?.checked ? null : url || original;
            const styles = key === 'cover' && form.querySelector('.cover-styles');
            if (styles) styles.hidden = Boolean(src);
            images.forEach(img => src ? img.src = src : img.removeAttribute('src'));
        }
        input?.addEventListener('change', refresh);
        remove?.addEventListener('change', refresh);
        refresh({});
    }
    form.addEventListener('invalid', event => {
        if (event.target === form.querySelector('section :invalid')) {
            show(event.target.closest('section'));
        }
    }, true);
})();
