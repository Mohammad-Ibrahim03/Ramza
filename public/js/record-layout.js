(() => {
    function apply(section, selected) {
        section.querySelectorAll('[data-record-option]').forEach((button) => {
            button.setAttribute('aria-pressed', String(button.dataset.recordOption === selected));
        });
        section.querySelectorAll('[data-record-view]').forEach((view) => {
            view.hidden = view.dataset.recordView !== selected;
        });
    }

    function initialize(root) {
        root.querySelectorAll('[data-record-layout]').forEach((section) => {
            let selected = section.dataset.recordDefault ?? 'table';
            try {
                const stored = localStorage.getItem('ramza.layout.' + section.dataset.recordLayout);
                if (stored === 'cards' || stored === 'table') selected = stored;
            } catch {
                // The toggle still works when browser storage is unavailable.
            }
            apply(section, selected);
            section.querySelector('[data-record-controls]').hidden = false;
        });
    }

    document.addEventListener('click', (event) => {
        const button = event.target.closest('[data-record-option]');
        const section = button?.closest('[data-record-layout]');
        if (!section) return;
        const selected = button.dataset.recordOption;
        apply(section, selected);
        try {
            localStorage.setItem('ramza.layout.' + section.dataset.recordLayout, selected);
        } catch {
            // Only saving the preference requires browser storage.
        }
    });
    initialize(document);
    document.addEventListener('ramza:workspace-loaded', (event) => initialize(event.detail));
})();
