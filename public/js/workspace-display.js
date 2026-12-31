(() => {
    const prefix = 'ramza:display:' + document.currentScript.dataset.owner + ':';
    const storage = (type, method, ...args) => {
        try { return window[type][method](...args); } catch { return null; }
    };
    const tipKey = prefix + 'tips';
    const tipIds = ['cover', 'cv'];
    for (const tip of document.querySelectorAll('[data-help-tip]')) {
        const key = tipKey + tip.dataset.helpTip;
        if (['localStorage','sessionStorage'].some(type => storage(type, 'getItem', key))) {
            tip.remove();
            continue;
        }
        for (const [type, label] of [['sessionStorage','Hide for this session'],['localStorage','Don’t show again']]) {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'btn btn-link btn-sm';
            button.textContent = label;
            button.onclick = () => { storage(type,'setItem',key,'1'); tip.remove(); };
            tip.append(button);
        }
    }
    document.querySelector('[data-reset-tips]')?.addEventListener('click', () => {
        for (const id of tipIds) {
            for (const type of ['localStorage','sessionStorage']) storage(type,'removeItem',tipKey + id);
        }
        document.querySelector('[data-tip-status]').textContent = 'Tips restored on this device.';
    });

    const session = document.querySelector('script[data-session]').dataset.session;
    const bound = new WeakSet();
    function bindEditors(root) {
        for (const trigger of root.querySelectorAll('[data-inline-toggle]')) {
            if (bound.has(trigger)) continue;
            bound.add(trigger);
            const editor = document.getElementById(trigger.getAttribute('aria-controls'));
            const key = 'ramza:forms:' + session + ':' + location.pathname + ':' + editor.id;
            function toggle(open, focus = true) {
                editor.hidden = !open;
                trigger.hidden = open;
                editor.parentElement.querySelector('dd').hidden = open;
                trigger.setAttribute('aria-expanded',String(open));
                storage('sessionStorage','setItem',key,open ? '1':'0');
                if (focus) (open ? editor.querySelector('input:not([type=hidden]),textarea,select') : trigger)?.focus();
            }
            trigger.onclick = () => toggle(true);
            editor.querySelector('[data-inline-close]').onclick = () => toggle(false);
            toggle(!editor.hidden || (performance.getEntriesByType('navigation')[0]?.type === 'reload' && storage('sessionStorage','getItem',key) === '1'),false);
        }
        for (const panel of root.querySelectorAll('[data-editor]')) {
            if (bound.has(panel)) continue;
            bound.add(panel);
            const grid = panel.closest('.admin-catalog-grid');
            if (grid) grid.before(panel);
            const trigger = document.querySelector('[data-editor-toggle="' + panel.id + '"]');
            const form = panel.querySelector('form');
            const groups = [...form.querySelectorAll('[data-stage]')];
            const finish = form.querySelector('[data-finish]');
            if (!trigger || !groups.length || !finish) continue;
            const pageKey = 'ramza:forms:' + session + ':' + location.pathname + ':' + panel.id;
            const last = Number(groups.at(-1).dataset.stage);
            const actions = document.createElement('div');
            actions.className = 'actions';
            const button = (label, fn) => {
                const b = document.createElement('button');
                b.type = 'button';
                b.className = 'btn btn-outline-primary';
                b.textContent = label;
                b.onclick = fn;
                actions.append(b);
                return b;
            };
            let current = 0;
            const count = document.createElement('strong');
            count.setAttribute('aria-live','polite');
            actions.append(count);
            const back = button('Back', () => show(current - 1));
            const next = button('Next', () => {
                if (groups.filter(g => !g.hidden).every(g => [...g.querySelectorAll('input,select,textarea')].every(el => el.reportValidity()))) show(current + 1);
            });
            button('Close', () => { show(-1); trigger.focus(); });
            actions.append(finish);
            form.append(actions);
            function show(index, focus = true) {
                panel.hidden = index < 0;
                panel.dataset.editorReady = '';
                trigger.setAttribute('aria-expanded', String(!panel.hidden));
                storage('sessionStorage','setItem',pageKey,String(index));
                if (panel.hidden) return;
                current = index;
                count.textContent = 'Step ' + (index+1) + ' of ' + (last+1);
                groups.forEach(g => g.hidden = Number(g.dataset.stage) !== index);
                back.hidden = !index;
                next.hidden = index === last;
                finish.hidden = index !== last;
                if (focus) panel.querySelector('h2').focus();
            }
            trigger.onclick = () => show(current);
            form.addEventListener('invalid', e => show(Number(e.target.closest('[data-stage]').dataset.stage),false),true);
            form.addEventListener('submit', e => {
                if (current !== last) { e.preventDefault(); next.click(); }
            });
            const saved = Number(storage('sessionStorage','getItem',pageKey) ?? -1);
            const invalid = panel.querySelector('[role=alert]')?.closest('[data-stage]');
            show(panel.hasAttribute('data-errors') ? Number(invalid?.dataset.stage || 0) :
                performance.getEntriesByType('navigation')[0]?.type === 'reload' && saved >= 0 && saved <= last ? saved : -1,false);
        }

    }
    bindEditors(document);
    document.addEventListener('ramza:workspace-loaded', e => bindEditors(e.detail));

    const menu = document.querySelector('.freelancer-rail-menu');
    if (!menu) return;
    const key = prefix + 'menu';
    const original = [...menu.querySelectorAll('[data-menu-item]')];
    const list = document.querySelector('[data-order-list]');
    const id = a => a.dataset.menuItem;
    let order = original.slice();
    try {
        const saved = JSON.parse(storage('localStorage','getItem',key));
        if (Array.isArray(saved)) order = [...new Set([...saved.map(k => original.find(a => id(a) === k)).filter(Boolean), ...original])];
    } catch {}
    function applyOrder() {
        const bottom = menu.querySelector('.freelancer-rail-bottom');
        order.forEach(link => menu.insertBefore(link, bottom));
    }
    applyOrder();
    if (!list) return;
    const modal = list.closest('dialog');
    const opener = document.querySelector('[data-order-editor]');
    const status = modal.querySelector('[data-order-status]');
    const rows = new Map();
    for (const link of original) {
        const row = document.createElement('button');
        row.type = 'button';
        row.dataset.item = id(link);
        const icon = link.querySelector('svg')?.cloneNode(true);
        if (icon) row.append(icon);
        row.append(link.title);
        rows.set(id(link), row);
    }
    const draw = links => list.replaceChildren(...links.map(link => rows.get(id(link))));
    draw(order);
    opener.hidden = false;
    modal.addEventListener('cancel', e => e.preventDefault());
    modal.addEventListener('close', () => { draw(order); list.scrollTop = 0; });
    modal.querySelector('[data-restore-order]').onclick = () => draw(original);
    modal.querySelector('[data-save-order]').onclick = () => {
        const ids = Array.from(list.children, row => row.dataset.item);
        if (storage('localStorage','setItem',key,JSON.stringify(ids)) === null) {
            status.classList.remove('visually-hidden');
            status.textContent = 'Allow browser storage to save your order.';
            return;
        }
        order = ids.map(item => original.find(link => id(link) === item));
        applyOrder();
        modal.close();
    };
    list.addEventListener('keydown', e => {
        const row = e.target.closest('button');
        if (!row || !['ArrowUp','ArrowDown'].includes(e.key)) return;
        e.preventDefault();
        if (e.key === 'ArrowUp') row.previousElementSibling?.before(row);
        else row.nextElementSibling?.after(row);
        row.focus();
        status.textContent = row.textContent + ', position ' + (Array.from(list.children).indexOf(row)+1);
    });
    let drag;
    list.addEventListener('pointerdown', e => {
        const row = e.target.closest('button');
        if (!row || e.button !== 0 || drag) return;
        drag = {row, pointer:e.pointerId, previous:[...list.children]};
        list.setPointerCapture(e.pointerId);
        row.classList.add('moving');
    });
    list.addEventListener('pointermove', e => {
        if (drag?.pointer !== e.pointerId) return;
        const {row} = drag;
        const box = list.getBoundingClientRect();
        if (e.clientY < box.top+24) list.scrollTop -= 16;
        if (e.clientY > box.bottom-24) list.scrollTop += 16;
        const target = Array.from(list.children).find(other => {
            const r = other.getBoundingClientRect();
            return other !== row && e.clientY < r.top + r.height/2;
        });
        if (row.nextElementSibling !== (target ?? null)) list.insertBefore(row,target ?? null);
    });
    function finish(e) {
        if (drag?.pointer !== e.pointerId) return;
        drag.row.classList.remove('moving');
        if (e.type === 'pointercancel') list.replaceChildren(...drag.previous);
        drag = null;
    }
    for (const event of ['pointerup','pointercancel','lostpointercapture']) list.addEventListener(event,finish);
})();

document.querySelectorAll('.avatar-custom').forEach(custom => {
    const option = custom.querySelector('input[type=radio]');
    function paint() {
        const colours = [...custom.querySelectorAll('[type=color]')].map(input => input.value);
        custom.querySelector('span').style.background = 'radial-gradient(circle,#0006,transparent 75%),linear-gradient(130deg,' + colours.join(',') + ')';
    }
    custom.addEventListener('input', () => {option.checked = true; paint()});
    paint();
});
