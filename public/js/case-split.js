const settlementForm = document.querySelector('.settlement form[data-held]');
if (settlementForm) {
    const panel = settlementForm.closest('.settlement');
    const held = Number(settlementForm.dataset.held);
    const money = new Intl.NumberFormat('en-US', {style: 'currency', currency: 'USD'});
    const update = () => {
        let total = 0;
        for (const field of settlementForm.querySelectorAll('input[type=number]')) {
            const [whole, fraction = ''] = field.value.split('.');
            if (/^\d{1,7}$/.test(whole) && /^\d{0,2}$/.test(fraction)) {
                total += Number(whole) * 100 + Number(fraction.padEnd(2, '0'));
            }
        }
        panel.querySelector('progress').value = total;
        panel.querySelector('output').textContent = 'Allocated ' + money.format(total / 100)
            + (held >= total ? ' · Remaining ' : ' · Over by ') + money.format(Math.abs(held - total) / 100);
    };
    settlementForm.addEventListener('input', update);
    window.addEventListener('pageshow', update);
    update();
}
