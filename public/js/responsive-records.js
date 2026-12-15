(() => {
    const selector = '.table-responsive table:not(.studio-project-table)';
    function label(table) {
        const headers = table.tHead?.rows[0]?.cells;
        if (!headers?.length) return;
        for (const body of table.tBodies) for (const row of body.rows) {
            for (const cell of row.cells) {
                const title = headers[cell.cellIndex]?.textContent.trim();
                if (cell.colSpan === 1 && title) cell.dataset.column = title;
            }
        }
        table.classList.add('labelled-records');
    }
    document.querySelectorAll(selector).forEach(label);
    new MutationObserver(changes => {
        const tables = new Set();
        for (const change of changes) {
            for (const node of change.addedNodes) {
                if (node.nodeType !== 1) continue;
                if (node.matches('tr, tbody, thead, th, td')) {
                    const table = node.closest(selector);
                    if (table) tables.add(table);
                }
                if (node.matches(selector)) tables.add(node);
                node.querySelectorAll(selector).forEach(t => tables.add(t));
            }
        }
        tables.forEach(label);
    }).observe(document.body, {subtree:true, childList:true});
})();
