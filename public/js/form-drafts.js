(() => {
    'use strict';
    const {session, confirmed} = document.currentScript.dataset;
    const root = 'ramza:forms:';
    const prefix = root + session + ':';
    const initialized = new WeakMap();
    const secret = /password|passcode|secret|token|otp|card_number|iban|cvv|bank|signature|captcha|consent|agree|accept_terms|payment_method/i;
    const editable = form => Array.from(form.elements).filter(el =>
        el.name && !secret.test(el.name) && !el.disabled &&
        el.matches('input,select,textarea') && !el.matches('[readonly],[data-no-draft]') &&
        !['password','file','hidden','submit','button','reset','image'].includes(el.type) &&
        !/one-time-code|cc-/.test(el.autocomplete || ''));
    function safe(fn) { try { return fn(); } catch { return null; } }
    safe(() => {
        for (const key of Object.keys(sessionStorage)) {
            if (!key.startsWith(root)) continue;
            if (!key.startsWith(prefix) || (confirmed && safe(() => JSON.parse(sessionStorage.getItem(key)))?.id === confirmed))
                sessionStorage.removeItem(key);
        }
    });
    // Remember only a restorable editor on a same-tab reload.
    const modalKey = prefix + 'dialog:' + location.pathname + location.search;
    const editor = dialog => dialog?.id && [...dialog.querySelectorAll('form')].some(form => initialized.has(form));
    window.addEventListener('pagehide', () => safe(() => {
        const dialog = document.querySelector('dialog[open]');
        if (editor(dialog)) sessionStorage.setItem(modalKey, dialog.id);
        else sessionStorage.removeItem(modalKey);
    }));
    window.addEventListener('load', () => safe(() => {
        const dialog = document.getElementById(sessionStorage.getItem(modalKey));
        sessionStorage.removeItem(modalKey);
        if (!confirmed && performance.getEntriesByType('navigation')[0]?.type === 'reload'
            && editor(dialog) && !document.querySelector('dialog[open]')) dialog.showModal();
    }));
    function setup(form) {
        if (initialized.has(form) || form.method !== 'post' || (form.querySelector('[type=password]') && !form.matches('[data-analytics=signup]')) ||
            form.matches('[data-no-draft]') || new URL(form.action).origin !== location.origin) return;
        const fields = editable(form);
        if (!fields.length || !fields.some(el => !['checkbox','radio'].includes(el.type))) return;
        const key = prefix + JSON.stringify([location.pathname + (form.dataset.draftChannel || ""), new URL(form.action).pathname, form.elements.kind?.value,
            form.closest('dialog,[data-inline-work],[data-editor]')?.id, form.id, form.elements._method?.value, form.elements.account_type?.value, fields.map(el => el.name)]);
        const get = el => ['checkbox','radio'].includes(el.type) ? el.checked :
            el.multiple ? [...el.selectedOptions].map(o => o.value) : el.value;
        let old = safe(() => JSON.parse(sessionStorage.getItem(key)));
        const topic = fields.findIndex(el => el.name === 'scope' && el.tagName === 'SELECT');
        if (old && (!Array.isArray(old.values) || old.values.length !== fields.length ||
            (topic !== -1 && !Array.from(fields[topic].options).some(o => o.value === old.values[topic])))) {
            safe(() => sessionStorage.removeItem(key));
            old = null;
        }
        const initial = fields.map(get);
        const id = old?.id || Array.from(crypto.getRandomValues(new Uint8Array(16)), n => n.toString(16).padStart(2,'0')).join('');
        if (old) {
            if (form.closest('[data-inline-profile]') && performance.getEntriesByType('navigation')[0]?.type === 'reload') form.closest('[data-inline-profile]').open = true;
            fields.forEach((el,i) => {
                const v = old.values[i];
                if (el.multiple && Array.isArray(v)) {
                    for (const o of el.options) o.selected = v.includes(o.value);
                } else if (['checkbox','radio'].includes(el.type)) {
                    el.checked = v === true;
                } else if (typeof v === 'string' && (el.tagName !== 'SELECT' || [...el.options].some(o => o.value === v))) {
                    el.value = v;
                }
            });
        }
        function save() {
            const values = fields.map(get);
            safe(() => {
                if (form.matches('[data-chat-send]') && !form.elements.body.value ||
                    !old && JSON.stringify(values) === JSON.stringify(initial)) sessionStorage.removeItem(key);
                else sessionStorage.setItem(key, JSON.stringify({id, values}));
            });
        }
        initialized.set(form, {save, key, id});
        form.addEventListener('reset', () => safe(() => sessionStorage.removeItem(key)));
    }
    const scan = node => {
        if (node.nodeType !== 1) return;
        if (node.matches('form')) setup(node);
        node.querySelectorAll('form').forEach(setup);
    };
    scan(document.body);
    new MutationObserver(records => records.forEach(r => r.addedNodes.forEach(scan)))
        .observe(document.body, {subtree:true, childList:true});
    for (const name of ['input','change','draft-change']) document.addEventListener(name, e => {
        const el = e.target;
        const form = el.form || el.closest('form');
        if (!form) return;
        if (el.dataset.draftInvalid) { el.setCustomValidity(''); delete el.dataset.draftInvalid; }
        if (form.matches('[data-chat-send]')) form.elements.body.setCustomValidity('');
        if (form.matches('[data-analytics=signup]')) form.elements.password_confirmation.setCustomValidity('');
        initialized.get(form)?.save();
    }, true);
    document.addEventListener('submit', e => {
        const form = e.target;
        if (form.method === 'dialog') return;
        const draft = initialized.get(form);
        draft?.save();
        const invalid = (el, message) => { el.dataset.draftInvalid = '1'; el.setCustomValidity(message); };
        for (const el of form.elements) {
            if (!el.willValidate || typeof el.value !== 'string') continue;
            if (el.required && ['text','textarea','search'].includes(el.type) && !el.value.trim()) invalid(el,'Please complete this field.');
            if (el.maxLength > 0 && el.value.length > el.maxLength) invalid(el,'Please shorten this field.');
            if (el.type === 'file' && el.files.length) {
                const allowed = el.accept.toLowerCase().split(',').map(x => x.trim()).filter(Boolean);
                for (const file of el.files) {
                    if (allowed.length && !allowed.some(x => x.startsWith('.') ? file.name.toLowerCase().endsWith(x)
                        : !file.type || (x.endsWith('/*') ? file.type.startsWith(x.slice(0,-1)) : file.type === x)))
                        invalid(el,'Select a supported file type.');
                    if (form.elements.applicant_email && file.size > 10485760) invalid(el,'Each file must be at most 10 MB.');
                }
                if (el.name === 'certificates[]' && el.files.length > 5) invalid(el,'Choose up to five certificates.');
            }
        }
        if (form.matches('[data-chat-send]')) {
            const {body,image} = form.elements;
            if (!body.value.trim() && !image.files.length) invalid(body,'Write a message or attach an image.');
            if (image.files[0]?.size > 2097152) invalid(body,'Choose an image up to 2 MB.');
        }
        if (form.matches('[data-analytics=signup]')) {
            const {password,password_confirmation,country} = form.elements;
            if (password.value !== password_confirmation.value) invalid(password_confirmation,'Passwords do not match.');
            if (/^jo$/i.test(country.value)) invalid(country,'Choose an eligible client country.');
        }
        if (form.matches('[data-proposal-form]')) {
            const {deadline_at,requirements,title} = form.elements;
            if (new Date(deadline_at.value) <= new Date()) invalid(deadline_at,'Choose a future deadline.');
            for (const el of [requirements,title]) if (/[^\p{Script=Latin}\p{Script=Common}\p{Script=Inherited}]/u.test(el.value)) invalid(el,'Use English for the proposal.');
        }
        if (!form.reportValidity()) {
            e.preventDefault();
            e.stopImmediatePropagation();
            form.removeAttribute('aria-busy');
            return;
        }
        if (draft && !form.matches('[data-chat-send], .cv-editor')) {
            form.addEventListener('formdata', event => event.formData.set('_draft_id', draft.id), {once:true});
        }
    }, true);
})();
