(() => {
    const root = document.querySelector('[data-rest-records]');
    if (!root) return;
    const find = (key) => root.querySelector(`[data-rest-${key}]`);
    const api = root.dataset.api.replace(/\/dashboard$/, '');
    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    const usd = new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD' });
    const schemas = {
        users: { columns: { full_name: 'Name', email: 'Email', role: 'Role', country: 'Country' }, fields: [
            ['full_name', 'Full name'], ['email', 'Email', 'email'], ['country', 'Country code'],
            ['password', 'Password', 'password'],
        ] },
        freelancers: { id: 'user_id', columns: { full_name: 'Name', headline: 'Headline', city: 'City', is_verified: 'Verified' } },
        services: { columns: { name: 'Service', category: 'Category', min_price_cents: 'Minimum price', is_active: 'Active' }, fields: [
            ['name', 'Name'], ['category', 'Category'], ['min_price_cents', 'Minimum price (USD cents)', 'number'],
            ['is_active', 'Active', 'checkbox'],
            ['concepts', 'Extra concept (cents)', 'number'], ['revisions', 'Extra revision (cents)', 'number'],
            ['deliverables', 'Extra deliverable (cents)', 'number'], ['days', 'Extra day (cents)', 'number'],
        ] },
        projects: { columns: { title: 'Project', client: 'Client', freelancer: 'Freelancer', status: 'Status' } },
        invoices: { columns: { number: 'Invoice', project_title: 'Project', client_total_cents: 'Client total' } },
        deliverables: { columns: { project_title: 'Project', version: 'Version', uploaded_at: 'Uploaded', released_at: 'Released' } },
    };
    const dialog = find('dialog');
    const form = find('form');
    const fields = find('fields');
    const submit = find('submit');
    const resultTable = find('results');
    let module = 'users';
    let currentPage = 1;
    let activeLoad;
    let currentAction;

    async function request(url, method = 'GET', body, signal) {
        const headers = { Accept: 'application/json' };
        if (body !== undefined) Object.assign(headers, { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf });
        const response = await fetch(url, { method, headers, signal, credentials: 'same-origin', cache: 'no-store',
            ...(body === undefined ? {} : { body: JSON.stringify(body) }) });
        if (response.status === 204) return null;
        const data = await response.json().catch(() => null);
        if (!response.ok || !data) {
            const errors = Object.values(data?.errors || {}).flat();
            throw new Error(errors.join(' ') || `Request failed (HTTP ${response.status}).`);
        }
        return data;
    }

    function button(label, action, style = 'outline-primary') {
        const control = document.createElement('button');
        control.type = 'button';
        control.className = `btn btn-sm btn-${style}`;
        control.textContent = label;
        control.addEventListener('click', action);
        return control;
    }

    function valueFor(row, key) {
        if (row[key] === null || row[key] === undefined || row[key] === '') return '—';
        if (key.endsWith('_cents')) return `${row.currency || 'USD'} ${(row[key] / 100).toFixed(2)}`;
        if (key.startsWith('is_')) return Number(row[key]) ? 'Yes' : 'No';
        return String(row[key]).replaceAll('_', ' ');
    }

    let rendered = new Map();
    let renderedModule;
    async function load(page = 1, message) {
        activeLoad?.abort();
        const pending = new AbortController();
        activeLoad = pending;
        const selected = module;
        const schema = schemas[selected];
        find('status').textContent = 'Loading records…';
        resultTable.hidden = true;
        const cards = find('cards');
        cards.replaceChildren();
        find('skeleton').hidden = false;
        find('pagination').hidden = true;
        const create = find('create');
        create.hidden = !schema.fields;
        create.textContent = selected === 'users' ? 'Create client' : 'Create service';
        try {
            const data = await request(`${api}/${selected}?page=${page}`, 'GET', undefined, pending.signal);
            if (pending.signal.aborted) return;
            if (!data.data.length && page > 1 && page > data.last_page) {
                load(data.last_page, message);
                return;
            }
            currentPage = data.current_page;
            const head = resultTable.tHead;
            const body = resultTable.tBodies[0];
            const nextRows = new Map();
            if (selected !== renderedModule) rendered.clear();
            head.replaceChildren();
            body.replaceChildren();
            const header = head.insertRow();
            Object.values(schema.columns).concat('Actions').forEach((label) => {
                const th = document.createElement('th');
                th.scope = 'col';
                th.textContent = label;
                header.append(th);
            });
            data.data.forEach((row) => {
                const signature = JSON.stringify(row);
                const existing = rendered.get(signature);
                if (existing) {
                    body.append(existing.tr);
                    cards.append(existing.card);
                    nextRows.set(signature, existing);
                    return;
                }
                const tr = body.insertRow();
                Object.keys(schema.columns).forEach((key) => { tr.insertCell().textContent = valueFor(row, key); });
                function actions() {
                    const controls = document.createElement('div');
                    controls.className = 'actions';
                    controls.append(button('View JSON', () => open('view', row)));
                    if (schema.fields) {
                        controls.append(button('Edit', () => open('edit', row)), button('Delete', () => open('delete', row), 'outline-danger'));
                    }
                    return controls;
                }
                tr.insertCell().append(actions());
                const card = document.createElement('article');
                card.className = 'panel workspace-project';
                const fields = document.createElement('dl');
                fields.className = 'record-card-fields';
                for (const [key, label] of Object.entries(schema.columns)) {
                    const term = document.createElement('dt');
                    const value = document.createElement('dd');
                    term.textContent = label;
                    value.textContent = valueFor(row, key);
                    fields.append(term, value);
                }
                card.append(fields, actions());
                cards.append(card);
                nextRows.set(signature, {tr, card});
            });
            rendered = nextRows;
            renderedModule = selected;
            resultTable.hidden = !data.data.length;
            find('pagination').hidden = data.last_page <= 1;
            find('page').textContent = `Page ${data.current_page} of ${data.last_page}`;
            find('prev').disabled = data.current_page <= 1;
            find('next').disabled = data.current_page >= data.last_page;
            find('status').textContent = message || (data.total ? `${data.total} records · GET ${api}/${selected}` : 'No records found.');
        } catch (error) {
            if (!pending.signal.aborted) find('status').textContent = error.message;
        } finally {
            if (activeLoad === pending) find('skeleton').hidden = true;
        }
    }

    function editFields(schema, data, creating) {
        schema.fields.forEach(([key, label, type = 'text']) => {
            if (key === 'password' && data.role === 'admin') return;
            const wrapper = document.createElement('label');
            const input = document.createElement('input');
            input.name = key;
            input.type = type;
            input.className = type === 'checkbox' ? 'form-check-input' : 'form-control';
            if (type === 'checkbox') input.checked = creating || Boolean(data[key]);
            else input.value = data[key] ?? data.pricing_rules?.[key] ?? '';
            input.required = ['full_name', 'email', 'country', 'name', 'category', 'min_price_cents'].includes(key)
                || (key === 'password' && creating);
            if (type === 'number') input.min = key === 'min_price_cents' ? '1' : '0';
            if (key === 'country') input.maxLength = 2;
            if (key === 'password') {
                input.minLength = 8;
                input.maxLength = 72;
                input.autocomplete = 'new-password';
                if (!creating) label += ' (leave blank to keep it)';
            }
            wrapper.append(document.createTextNode(label), input);
            if (key === 'min_price_cents') {
                const output = document.createElement('small');
                const updatePrice = () => { output.textContent = input.value === '' ? '' : usd.format(Number(input.value) / 100); };
                input.addEventListener('input', updatePrice);
                updatePrice();
                wrapper.append(output);
            }
            fields.append(wrapper);
        });
    }

    async function open(action, row) {
        const schema = schemas[module];
        const base = `${api}/${module}`;
        const url = row ? `${base}/${encodeURIComponent(row[schema.id || 'id'])}` : base;
        const state = { action, url };
        currentAction = state;
        find('dialog-title').textContent = { view: 'API response', create: 'Create record', edit: 'Edit record', delete: 'Confirm deletion' }[action];
        find('dialog-status').textContent = action === 'delete' ? `Delete ${row.full_name || row.name}? This action changes the real database.` : '';
        find('json').hidden = true;
        form.hidden = true;
        fields.replaceChildren();
        submit.disabled = false;
        submit.toggleAttribute('data-delete-action', action === 'delete');
        submit.textContent = action === 'delete' ? 'Delete record' : 'Save record';
        dialog.showModal();
        if (action === 'delete') {
            form.hidden = false;
            return;
        }
        try {
            const data = action === 'create' ? {} : await request(url);
            if (state !== currentAction || !dialog.open) return;
            if (action === 'view') {
                find('json').textContent = JSON.stringify(data, null, 2);
                find('json').hidden = false;
            } else {
                editFields(schema, data.data ?? {}, action === 'create');
                form.hidden = false;
            }
        } catch (error) {
            if (state === currentAction && dialog.open) find('dialog-status').textContent = error.message;
        }
    }

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const state = currentAction;
        if (!state || submit.disabled) return;
        const method = { create: 'POST', edit: 'PATCH', delete: 'DELETE' }[state.action];
        const body = {};
        for (const input of fields.querySelectorAll('input')) {
            if (input.type === 'checkbox') body[input.name] = input.checked;
            else if (input.value !== '') body[input.name] = input.type === 'number' ? Number(input.value) : input.value;
        }
        if (method === 'DELETE') body.confirmation = true;
        submit.disabled = true;
        try {
            await request(state.url, method, body);
            if (state === currentAction && dialog.open) dialog.close();
            load(method === 'POST' ? 1 : currentPage, `${method} succeeded.`);
            request(root.dataset.api).then(({ counts }) => {
                for (const metric of document.querySelectorAll('[data-marketplace-count]')) {
                    metric.textContent = Number(counts[metric.dataset.marketplaceCount]).toLocaleString('en-US');
                }
            }).catch(() => { /* A failed summary refresh does not change the mutation result. */ });
        } catch (error) {
            if (state === currentAction && dialog.open) find('dialog-status').textContent = error.message;
        } finally {
            if (state === currentAction) submit.disabled = false;
        }
    });

    const tabs = root.querySelectorAll('[data-rest-table]');
    tabs.forEach((tab) => tab.addEventListener('click', () => {
        module = tab.dataset.restTable;
        tabs.forEach((item) => item.setAttribute('aria-pressed', String(item === tab)));
        load();
    }));
    find('create').addEventListener('click', () => open('create'));
    find('prev').addEventListener('click', () => load(currentPage - 1));
    find('next').addEventListener('click', () => load(currentPage + 1));
    load();
})();
