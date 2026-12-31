(() => {
    const currency = new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD' });
    const selector = 'input[type="number"][name$="_cents"], input[type="number"][name^="prices["], input[type="number"][data-money-cents]';
    let nextId = 0;

    function bind(root) {
        root.querySelectorAll(selector).forEach((input) => {
            if (input.dataset.moneyPreview) return;
            const placeholder = input.nextElementSibling?.matches('[data-money-placeholder]');
            const preview = placeholder ? input.nextElementSibling : document.createElement('output');
            preview.id = `ramza-money-preview-${++nextId}`;
            preview.className = 'money-input-preview';
            input.dataset.moneyPreview = preview.id;
            input.setAttribute('aria-describedby', [input.getAttribute('aria-describedby'), preview.id].filter(Boolean).join(' '));
            if (!placeholder) input.after(preview);
            function update() {
                const cents = input.valueAsNumber;
                preview.textContent = Number.isSafeInteger(cents) && cents >= 0
                    ? `${currency.format(cents / 100)} USD`
                    : '10,000 cents = $100.00 USD';
            }
            input.addEventListener('input', update);
            update();
        });
    }

    bind(document);
    document.addEventListener('ramza:workspace-loaded', (event) => bind(event.detail));
})();
