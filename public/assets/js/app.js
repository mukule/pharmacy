// Hesabu Pharmacy - shared front-end helpers
(function () {
    'use strict';

    // CSRF for fetch() calls (CodeIgniter regenerates the hash after each POST).
    window.Hesabu = {
        csrf() {
            return {
                name: document.querySelector('meta[name="csrf-name"]').content,
                hash: document.querySelector('meta[name="csrf-hash"]').content,
            };
        },
        setCsrf(hash) {
            if (hash) document.querySelector('meta[name="csrf-hash"]').content = hash;
        },
        async postJSON(url, data) {
            const res = await fetch(url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': this.csrf().hash,
                },
                body: JSON.stringify(data),
                credentials: 'same-origin',
            });
            let body = {};
            try { body = await res.json(); } catch (e) { body = { error: 'Unexpected server response (' + res.status + ').' }; }
            this.setCsrf(res.headers.get('X-CSRF-TOKEN') || body.csrf);
            return { ok: res.ok, status: res.status, body };
        },
        money(n) {
            return 'KES ' + Number(n).toLocaleString('en-KE', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        },
    };

    // Confirm buttons: <button data-confirm="Are you sure?">
    document.addEventListener('click', (e) => {
        const el = e.target.closest('[data-confirm]');
        if (el && !confirm(el.dataset.confirm)) e.preventDefault();
    });

    document.querySelectorAll('.table-responsive > table').forEach((table) => {
        const headers = table.tHead?.rows[table.tHead.rows.length - 1];
        if (!headers) return;

        const labels = Array.from(headers.cells, (cell) => cell.textContent.trim());
        table.classList.add('mobile-table-cards');
        table.parentElement.classList.add('mobile-table-cards-wrap');

        const labelCells = () => {
            table.querySelectorAll('tbody tr, tfoot tr').forEach((row) => {
                Array.from(row.cells).forEach((cell, index) => {
                    if (cell.colSpan > 1) return;
                    cell.dataset.label = labels[index] || '';
                });
            });
        };

        labelCells();
        if (table.tBodies[0] && 'MutationObserver' in window) {
            new MutationObserver(labelCells).observe(table.tBodies[0], { childList: true, subtree: true });
        }
    });

    const sidebarToggle = document.getElementById('sidebar-toggle');
    if (sidebarToggle) {
        const collapsed = localStorage.getItem('sidebar-collapsed') === 'true';
        document.body.classList.toggle('sidebar-collapsed', collapsed);
        sidebarToggle.setAttribute('aria-expanded', String(!collapsed));
        sidebarToggle.setAttribute('aria-label', collapsed ? 'Expand sidebar' : 'Collapse sidebar');
        sidebarToggle.title = collapsed ? 'Expand sidebar' : 'Collapse sidebar';

        sidebarToggle.addEventListener('click', () => {
            const isCollapsed = document.body.classList.toggle('sidebar-collapsed');
            localStorage.setItem('sidebar-collapsed', String(isCollapsed));
            sidebarToggle.setAttribute('aria-expanded', String(!isCollapsed));
            sidebarToggle.setAttribute('aria-label', isCollapsed ? 'Expand sidebar' : 'Collapse sidebar');
            sidebarToggle.title = isCollapsed ? 'Expand sidebar' : 'Collapse sidebar';
        });
    }

    // PWA service worker
    if ('serviceWorker' in navigator) {
        window.addEventListener('load', () => navigator.serviceWorker.register('/sw.js').catch(() => {}));
    }
})();
