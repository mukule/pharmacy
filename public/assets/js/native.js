/* Hesabu Pharmacy - native bridges with web fallbacks.
 *
 *   HesabuScanner.isSupported()        -> bool
 *   HesabuScanner.scan()               -> Promise<string|null>
 *   HesabuPrinter.print(receipt)       -> Promise<void>
 *   HesabuPrinter.share(receipt)       -> Promise<void>
 *   HesabuPrinter.forgetPrinter()
 *
 * Inside the Hesabu Android app (Capacitor shell, see docs/ANDROID.md):
 *   - scanning uses @capacitor-mlkit/barcode-scanning  (Capacitor.Plugins.BarcodeScanner)
 *   - printing uses @kduma-autoid/capacitor-bluetooth-printer (Capacitor.Plugins.BluetoothPrinter),
 *     Bluetooth Classic (SPP) ESC/POS printers, 58 mm (32 cols) or 80 mm (48 cols).
 * In a normal browser / PWA:
 *   - scanning uses the BarcodeDetector API + camera when available
 *   - printing falls back to window.print() (receipt page has 80 mm print CSS).
 *
 * Receipt object:
 * {pharmacy, branch, address, phone, kra_pin, receipt_no, date, cashier,
 *  items:[{name, qty, unit_price, line_total}], subtotal, discount, total,
 *  payment_method, payment_ref, tendered, change, customer_name, footer, voided}
 */
(function () {
    'use strict';

    const LS_PRINTER = 'hesabu.printerAddress';
    const LS_WIDTH = 'hesabu.printerWidth'; // '58' or '80'

    function plugins() {
        return (window.Capacitor && window.Capacitor.Plugins) || {};
    }

    function isNativeApp() {
        return !!(window.Capacitor && typeof window.Capacitor.isNativePlatform === 'function' && window.Capacitor.isNativePlatform());
    }

    // ------------------------------------------------------------------
    // Scanner
    // ------------------------------------------------------------------
    const WEB_FORMATS = ['ean_13', 'ean_8', 'upc_a', 'upc_e', 'code_128', 'code_39', 'qr_code'];

    async function nativeScan() {
        const scanner = plugins().BarcodeScanner;
        const perm = await scanner.requestPermissions();
        if (perm && perm.camera && perm.camera !== 'granted' && perm.camera !== 'limited') {
            alert('Camera permission is needed to scan barcodes.');
            return null;
        }
        const result = await scanner.scan();
        const code = result && result.barcodes && result.barcodes[0];
        return code ? (code.rawValue || code.displayValue || null) : null;
    }

    function webScan() {
        return new Promise(async (resolve) => {
            let stream = null;
            let stopped = false;
            let detector;
            try {
                const supported = typeof BarcodeDetector.getSupportedFormats === 'function'
                    ? await BarcodeDetector.getSupportedFormats() : WEB_FORMATS;
                detector = new BarcodeDetector({ formats: WEB_FORMATS.filter((f) => supported.includes(f)) });
            } catch (e) {
                detector = new BarcodeDetector();
            }

            const overlay = document.createElement('div');
            overlay.style.cssText = 'position:fixed;inset:0;z-index:2000;background:#000;display:flex;flex-direction:column;align-items:center;justify-content:center';
            overlay.innerHTML =
                '<video playsinline muted style="width:100%;max-height:80vh;object-fit:cover"></video>' +
                '<div style="position:absolute;top:50%;left:10%;right:10%;height:0;border-top:2px solid #f43f5e;box-shadow:0 0 8px #f43f5e"></div>' +
                '<div style="color:#fff;margin:.75rem;font:14px system-ui">Point the camera at the barcode</div>' +
                '<button type="button" style="padding:.6rem 1.5rem;border:0;border-radius:.5rem;font:16px system-ui">Cancel</button>';
            document.body.appendChild(overlay);
            const video = overlay.querySelector('video');

            function finish(value) {
                if (stopped) return;
                stopped = true;
                if (stream) stream.getTracks().forEach((t) => t.stop());
                overlay.remove();
                resolve(value);
            }
            overlay.querySelector('button').addEventListener('click', () => finish(null));

            try {
                stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: { ideal: 'environment' } }, audio: false });
            } catch (e) {
                alert('Could not open the camera. Check camera permission, or type the barcode instead.');
                finish(null);
                return;
            }
            video.srcObject = stream;
            await video.play().catch(() => {});

            const tick = async () => {
                if (stopped) return;
                try {
                    const codes = await detector.detect(video);
                    if (codes && codes.length) {
                        if (navigator.vibrate) navigator.vibrate(80);
                        finish(codes[0].rawValue);
                        return;
                    }
                } catch (e) { /* frame not ready */ }
                setTimeout(tick, 150);
            };
            tick();
        });
    }

    window.HesabuScanner = {
        isSupported() {
            return !!plugins().BarcodeScanner || ('BarcodeDetector' in window && !!(navigator.mediaDevices && navigator.mediaDevices.getUserMedia));
        },
        async scan() {
            try {
                if (plugins().BarcodeScanner) return await nativeScan();
                if ('BarcodeDetector' in window && navigator.mediaDevices) return await webScan();
            } catch (e) {
                console.error('Scan failed', e);
                return null;
            }
            alert('Scanning not supported on this device; type the barcode instead.');
            return null;
        },
    };

    // ------------------------------------------------------------------
    // Receipt formatting (shared by ESC/POS and share text)
    // ------------------------------------------------------------------
    function amt(v) {
        const n = Number(v || 0);
        return n.toLocaleString('en-KE', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function ascii(s) {
        // Thermal printers use a single-byte code page: strip anything outside printable ASCII.
        return String(s == null ? '' : s).normalize('NFKD').replace(/[^\x20-\x7E]/g, '');
    }

    function padRight(s, n) { s = ascii(s); return s.length >= n ? s.slice(0, n) : s + ' '.repeat(n - s.length); }
    function padLeft(s, n) { s = ascii(s); return s.length >= n ? s.slice(0, n) : ' '.repeat(n - s.length) + s; }
    function center(s, n) { s = ascii(s).slice(0, n); const l = Math.floor((n - s.length) / 2); return ' '.repeat(l) + s; }
    function row(left, right, n) {
        right = ascii(right);
        return padRight(left, Math.max(1, n - right.length - 1)) + ' ' + right;
    }
    function wrap(s, n) {
        const out = [];
        let cur = '';
        ascii(s).split(/\s+/).filter(Boolean).forEach((word) => {
            while (word.length > n) { // hard-split words longer than a line
                if (cur) { out.push(cur); cur = ''; }
                out.push(word.slice(0, n));
                word = word.slice(n);
            }
            if (!cur) cur = word;
            else if (cur.length + 1 + word.length <= n) cur += ' ' + word;
            else { out.push(cur); cur = word; }
        });
        out.push(cur);
        return out;
    }

    const METHOD_LABELS = { cash: 'Cash', mpesa: 'M-Pesa', card: 'Card', credit: 'Credit' };

    function receiptLines(r, cols) {
        const L = [];
        const line = '-'.repeat(cols);
        L.push({ t: r.pharmacy || '', bold: true, center: true, big: true });
        if (r.branch) L.push({ t: r.branch, center: true });
        if (r.address) wrap(r.address, cols).forEach((t) => L.push({ t, center: true }));
        if (r.phone) L.push({ t: 'Tel: ' + r.phone, center: true });
        if (r.kra_pin) L.push({ t: 'PIN: ' + r.kra_pin, center: true });
        L.push({ t: line });
        if (r.voided) L.push({ t: '*** VOIDED ***', bold: true, center: true });
        L.push({ t: 'Receipt: ' + (r.receipt_no || '') });
        L.push({ t: 'Date: ' + (r.date || '') });
        if (r.cashier) L.push({ t: 'Served by: ' + r.cashier });
        if (r.customer_name) L.push({ t: 'Customer: ' + r.customer_name });
        L.push({ t: line });
        (r.items || []).forEach((it) => {
            wrap(it.name, cols).forEach((t) => L.push({ t }));
            L.push({ t: row('  ' + it.qty + ' x ' + amt(it.unit_price), amt(it.line_total), cols) });
        });
        L.push({ t: line });
        L.push({ t: row('Subtotal', amt(r.subtotal), cols) });
        if (Number(r.discount) > 0) L.push({ t: row('Discount', '-' + amt(r.discount), cols) });
        L.push({ t: row('TOTAL KES', amt(r.total), cols), bold: true });
        L.push({ t: row('Paid by', (METHOD_LABELS[r.payment_method] || r.payment_method || '') + (r.payment_ref ? ' ' + r.payment_ref : ''), cols) });
        if (r.tendered != null && r.tendered !== '') {
            L.push({ t: row('Tendered', amt(r.tendered), cols) });
            L.push({ t: row('Change', amt(r.change), cols) });
        }
        L.push({ t: line });
        if (r.footer) wrap(r.footer, cols).forEach((t) => L.push({ t, center: true }));
        L.push({ t: 'Thank you. Get well soon!', center: true });
        L.push({ t: 'Powered by myhesabu.co.ke', center: true });
        return L;
    }

    // ESC/POS byte string (each char = one byte).
    const ESC = '\x1B', GS = '\x1D';
    function escpos(r, cols) {
        let out = ESC + '@';                       // initialise
        out += ESC + 't' + '\x00';                 // code page PC437
        receiptLines(r, cols).forEach((l) => {
            out += ESC + 'a' + (l.center ? '\x01' : '\x00');
            out += ESC + 'E' + (l.bold ? '\x01' : '\x00');
            out += GS + '!' + (l.big ? '\x11' : '\x00');
            const width = l.big ? Math.floor(cols / 2) : cols;
            const text = l.center ? ascii(l.t).slice(0, width) : padRight(l.t, width).replace(/\s+$/, '');
            out += text + '\n';
        });
        out += ESC + 'a' + '\x00' + ESC + 'E' + '\x00' + GS + '!' + '\x00';
        out += '\n\n\n';
        out += GS + 'V' + '\x42' + '\x00';         // partial cut (ignored by printers without cutter)
        return out;
    }

    function plainText(r, cols) {
        return receiptLines(r, cols).map((l) => (l.center ? center(l.t, cols) : l.t)).join('\n');
    }

    // ------------------------------------------------------------------
    // Printer
    // ------------------------------------------------------------------
    function printerCols() {
        return localStorage.getItem(LS_WIDTH) === '80' ? 48 : 32;
    }

    async function choosePrinter(bt) {
        const res = await bt.list();
        const devices = (res && (res.devices || res.data)) || [];
        if (!devices.length) {
            alert('No paired Bluetooth printers found. Pair the printer in Android Bluetooth settings first.');
            return null;
        }
        const menu = devices.map((d, i) => (i + 1) + '. ' + (d.name || 'Printer') + ' (' + d.address + ')').join('\n');
        const pick = prompt('Choose receipt printer:\n' + menu, '1');
        const dev = devices[parseInt(pick, 10) - 1];
        if (!dev) return null;
        const width = prompt('Paper width in mm (58 or 80):', localStorage.getItem(LS_WIDTH) || '58');
        localStorage.setItem(LS_WIDTH, width === '80' ? '80' : '58');
        localStorage.setItem(LS_PRINTER, dev.address);
        return dev.address;
    }

    async function nativePrint(receipt) {
        const bt = plugins().BluetoothPrinter;
        let address = localStorage.getItem(LS_PRINTER);
        if (!address) address = await choosePrinter(bt);
        if (!address) return false;
        try {
            await bt.connect({ address });
        } catch (e) {
            // Printer off or out of range: let the user pick again next time.
            localStorage.removeItem(LS_PRINTER);
            throw e;
        }
        try {
            await bt.print({ data: escpos(receipt, printerCols()) });
        } finally {
            try { await bt.disconnect(); } catch (e) { /* ignore */ }
        }
        return true;
    }

    window.HesabuPrinter = {
        hasNativePrinter() {
            return isNativeApp() && !!plugins().BluetoothPrinter;
        },
        async print(receipt) {
            if (this.hasNativePrinter()) {
                // window.print() does not work inside an Android WebView, so never fall back to it here.
                try {
                    await nativePrint(receipt);
                    return;
                } catch (e) {
                    console.error('Bluetooth print failed', e);
                    alert('Could not print to the Bluetooth printer. Check it is on and paired, then try again.');
                    return;
                }
            }
            window.print();
        },
        async share(receipt) {
            const text = plainText(receipt, 32);
            if (navigator.share) {
                try {
                    await navigator.share({ title: 'Receipt ' + (receipt.receipt_no || ''), text });
                    return;
                } catch (e) {
                    if (e && e.name === 'AbortError') return;
                }
            }
            const phone = String(receipt.customer_phone || '').replace(/\D/g, '').replace(/^0/, '254');
            window.open('https://wa.me/' + (phone || '') + '?text=' + encodeURIComponent(text), '_blank', 'noopener');
        },
        forgetPrinter() {
            localStorage.removeItem(LS_PRINTER);
        },
        setPaperWidth(mm) {
            localStorage.setItem(LS_WIDTH, String(mm) === '80' ? '80' : '58');
        },
        // Exposed for testing / preview.
        _text: plainText,
        _escpos: escpos,
    };
})();
