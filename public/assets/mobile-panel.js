/* Mobile enhancement only: menus use normal authenticated links, forms are never duplicated. */
(() => {
    const drawer = document.getElementById('mobileAdminNavigation');
    const triggers = Array.from(document.querySelectorAll('[data-mobile-nav-open]'));
    const mobile = window.matchMedia('(max-width: 820px)');
    let opener = null;
    if (drawer && typeof drawer.showModal === 'function') {
        const close = () => { if (drawer.open) drawer.close(); };
        triggers.forEach(trigger => trigger.addEventListener('click', () => {
            if (!mobile.matches || drawer.open) return;
            opener = trigger;
            drawer.showModal();
            document.body.classList.add('mobile-navigation-open');
            triggers.forEach(button => button.setAttribute('aria-expanded', 'true'));
        }));
        drawer.querySelectorAll('[data-mobile-nav-close]').forEach(button => button.addEventListener('click', close));
        drawer.addEventListener('click', event => {
            if (event.target !== drawer) return;
            const rect = drawer.getBoundingClientRect();
            if (event.clientX < rect.left || event.clientX > rect.right || event.clientY < rect.top || event.clientY > rect.bottom) close();
        });
        drawer.addEventListener('close', () => {
            document.body.classList.remove('mobile-navigation-open');
            triggers.forEach(button => button.setAttribute('aria-expanded', 'false'));
            if (mobile.matches) opener?.focus();
            opener = null;
        });
        mobile.addEventListener('change', () => { if (!mobile.matches) close(); });
    }

    // Convert simple ledgers to cards without cloning controls, changing form
    // ownership or losing columns. Complex/merged tables stay scrollable.
    document.querySelectorAll('main .tablewrap table.table').forEach(table => {
        const headerRows = table.tHead?.rows;
        if (!headerRows || headerRows.length !== 1) return;
        const headers = Array.from(headerRows[0].cells);
        if (!headers.length || headers.some(cell => cell.colSpan !== 1 || cell.rowSpan !== 1)) return;
        const rows = Array.from(table.tBodies).flatMap(body => Array.from(body.rows));
        if (rows.some(row => !(row.cells.length === 1 && row.cells[0].colSpan === headers.length) &&
            (row.cells.length !== headers.length || Array.from(row.cells).some(cell => cell.colSpan !== 1 || cell.rowSpan !== 1)))) return;
        table.classList.add('mobile-record-table');
        // Explicit table roles preserve semantics when CSS changes display.
        table.setAttribute('role', 'table');
        table.tHead.setAttribute('role', 'rowgroup');
        headerRows[0].setAttribute('role', 'row');
        headers.forEach(cell => cell.setAttribute('role', 'columnheader'));
        Array.from(table.tBodies).forEach(body => body.setAttribute('role', 'rowgroup'));
        rows.forEach(row => {
            row.setAttribute('role', 'row');
            const empty = row.cells.length === 1 && row.cells[0].colSpan === headers.length;
            Array.from(row.cells).forEach((cell, index) => {
                cell.setAttribute('role', 'cell');
                if (empty) { cell.classList.add('mobile-record-empty'); return; }
                const label = headers[index].textContent.trim();
                cell.dataset.mobileLabel = label;
                const value = document.createElement('div');
                value.className = 'mobile-record-value';
                while (cell.firstChild) value.appendChild(cell.firstChild);
                cell.appendChild(value);
                if (/^(aksi|atur)$/i.test(label)) cell.classList.add('mobile-record-actions');
            });
        });
    });
})();
