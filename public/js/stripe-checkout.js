(() => {
    const root = document.querySelector('[data-stripe-checkout]');
    if (!root) return;
    const form = root.querySelector('[data-stripe-form]');
    const button = form.querySelector('button');
    const status = form.querySelector('[data-stripe-status]');
    const total = root.querySelector('[data-stripe-total]');

    async function initialize() {
        const stripe = window.Stripe(root.dataset.key);
        const light = document.documentElement.dataset.bsTheme === 'light';
        const checkout = stripe.initCheckoutElementsSdk({
            clientSecret: root.dataset.secret,
            elementsOptions: {
                appearance: {
                    theme: light ? 'stripe' : 'night',
                    variables: light
                        ? { colorPrimary: '#6a38a5', colorBackground: '#fff', colorText: '#251a35', borderRadius: '12px' }
                        : { colorPrimary: '#c595ed', colorBackground: '#261e33', colorText: '#f8eeff', borderRadius: '12px' },
                },
            },
        });
        const payment = checkout.createPaymentElement();
        const result = await checkout.loadActions();
        if (result.type !== 'success') throw new Error('Checkout unavailable');
        const { actions } = result;
        const showTotal = (session) => { total.textContent = session.total.total.amount; };
        showTotal(actions.getSession());
        checkout.on('change', showTotal);
        payment.on('ready', () => {
            status.textContent = '';
            button.disabled = false;
        });
        payment.on('loaderror', () => {
            status.textContent = 'Stripe could not load the card form. Refresh to try again.';
            button.disabled = true;
        });
        payment.mount(form.querySelector('[data-stripe-element]'));

        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            if (button.disabled) return;
            button.disabled = true;
            form.classList.add('payment-pending');
            status.textContent = 'Confirming with Stripe…';
            try {
                const confirmation = await actions.confirm({ redirect: 'if_required' });
                if (confirmation.type === 'error') {
                    form.classList.remove('payment-pending');
                    status.textContent = confirmation.error.message;
                    button.disabled = false;
                    return;
                }
                window.location.assign(root.dataset.return);
            } catch {
                form.classList.remove('payment-pending');
                status.textContent = 'Stripe could not confirm the payment. Refresh to check its status before trying again.';
            }
        });
    }

    initialize().catch(() => {
        status.textContent = 'Stripe checkout is unavailable. Refresh to try again.';
    });
})();
