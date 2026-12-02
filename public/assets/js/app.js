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

    document.querySelectorAll('[data-password-toggle]').forEach((toggle) => {
        const input = document.getElementById(toggle.dataset.passwordToggle);
        const icon = toggle.querySelector('.bi');
        if (!(input instanceof HTMLInputElement) || !icon) return;

        toggle.addEventListener('click', () => {
            const showPassword = input.type === 'password';
            input.type = showPassword ? 'text' : 'password';
            icon.classList.toggle('bi-eye', !showPassword);
            icon.classList.toggle('bi-eye-slash', showPassword);
            toggle.setAttribute('aria-label', showPassword ? 'Hide password' : 'Show password');
            toggle.setAttribute('title', showPassword ? 'Hide password' : 'Show password');
            toggle.setAttribute('aria-pressed', String(showPassword));
        });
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

    const installPanel = document.getElementById('pwa-install-panel');
    const installButton = document.getElementById('pwa-install-button');
    const installHelp = document.getElementById('pwa-install-help');
    if (installPanel && installButton && installHelp) {
        const isIOS = /iphone|ipad|ipod/i.test(navigator.userAgent)
            || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
        const isInstalled = window.matchMedia('(display-mode: standalone)').matches
            || navigator.standalone === true;
        let deferredInstallPrompt = null;

        if (isInstalled) {
            installPanel.hidden = true;
        } else {
            installHelp.textContent = isIOS
                ? 'On iPhone or iPad, open this page in Safari, tap Share, then Add to Home Screen.'
                : 'If no install prompt appears, open your browser menu and choose Install app or Add to Home Screen.';

            window.addEventListener('beforeinstallprompt', (event) => {
                event.preventDefault();
                deferredInstallPrompt = event;
                installHelp.textContent = 'Tap Install app to add MyHesabu Pharmacy to your device.';
            });

            installButton.addEventListener('click', async () => {
                if (!deferredInstallPrompt) {
                    installHelp.textContent = isIOS
                        ? 'In Safari, tap Share, then choose Add to Home Screen.'
                        : 'Open your browser menu and choose Install app or Add to Home Screen.';
                    return;
                }

                const prompt = deferredInstallPrompt;
                deferredInstallPrompt = null;
                try {
                    await prompt.prompt();
                    const choice = await prompt.userChoice;
                    installHelp.textContent = choice.outcome === 'accepted'
                        ? 'MyHesabu Pharmacy is being installed.'
                        : 'You can install it later from your browser menu.';
                } catch (error) {
                    console.error('PWA installation prompt failed.', error);
                    installHelp.textContent = 'Use your browser menu to install MyHesabu Pharmacy.';
                }
            });

            window.addEventListener('appinstalled', () => {
                installPanel.hidden = true;
            });
        }
    }

    // PWA service worker
    if ('serviceWorker' in navigator) {
        window.addEventListener('load', () => navigator.serviceWorker.register('/sw.js').catch(() => {}));
    }
})();
