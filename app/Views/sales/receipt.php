<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Receipt <?= esc($sale['receipt_no']) ?></title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            padding: 18px 8px;
            background: #eef0f2;
            color: #111;
            font: 10px/1.35 "Courier New", monospace;
        }
        .receipt {
            width: 58mm;
            max-width: 100%;
            margin: 0 auto;
            padding: 4mm 3mm;
            background: #fff;
            box-shadow: 0 2px 12px #0002;
            overflow-wrap: anywhere;
        }
        .center { text-align: center; }
        .muted { color: #444; }
        .rule { margin: 8px 0; border-top: 1px dashed #333; }
        .marker { font-weight: bold; }
        h1 {
            margin: 8px 0;
            font-size: 13px;
            line-height: 1.2;
            text-align: center;
            text-transform: uppercase;
        }
        .shop-name {
            margin: 4px 0;
            font-size: 14px;
            font-weight: bold;
            text-align: center;
            text-transform: uppercase;
        }
        .metadata p { margin: 2px 0; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 3px 1px; vertical-align: top; }
        th { border-bottom: 1px dashed #333; text-align: left; }
        .number { text-align: right; white-space: nowrap; }
        .qty { width: 8%; }
        .item { width: 38%; }
        .unit-price { width: 24%; }
        .amount { width: 30%; }
        .summary-row { display: flex; justify-content: space-between; gap: 8px; padding: 2px 0; }
        .grand-total {
            margin-top: 5px;
            padding: 5px 0;
            border-top: 1px dashed #333;
            border-bottom: 1px dashed #333;
            font-size: 14px;
            font-weight: bold;
        }
        .payment-details { margin-top: 8px; white-space: pre-line; }
        .screen-actions { margin: 0 auto 12px; text-align: center; }
        .screen-actions button {
            padding: 8px 14px;
            border: 0;
            border-radius: 5px;
            background: #176b58;
            color: #fff;
            font: 600 14px Arial, sans-serif;
            cursor: pointer;
        }
        @page { size: 58mm auto; margin: 2mm; }
        @media print {
            body { width: 58mm; margin: 0; padding: 0; background: #fff; }
            .receipt { width: 100%; max-width: none; margin: 0; padding: 0; box-shadow: none; }
            .screen-actions { display: none; }
        }
    </style>
</head>
<body>
    <div class="screen-actions">
        <button type="button" onclick="window.print()">Print receipt</button>
    </div>
    <main class="receipt">
        <div class="center marker">*** START OF RECEIPT ***</div>
        <div class="rule"></div>
        <div class="shop-name"><?= esc($tenant['receipt_name'] ?: $tenant['name']) ?></div>
        <div class="metadata center">
            <?php if (! empty($tenant['address'])): ?><p><?= nl2br(esc($tenant['address'])) ?></p><?php endif ?>
            <?php if (! empty($branch['name'])): ?><p>BRANCH: <?= esc($branch['name']) ?></p><?php endif ?>
            <?php if (! empty($branch['code'])): ?>
                <p><?= empty($tenant['kra_pin']) ? 'LOCATION NO' : 'BRANCH CODE' ?>: <?= esc($branch['code']) ?></p>
            <?php endif ?>
            <?php if (! empty($branch['location'])): ?><p><?= esc($branch['location']) ?></p><?php endif ?>
            <?php if (! empty($branch['phone'] ?? $tenant['phone'])): ?><p>TEL: <?= esc($branch['phone'] ?: $tenant['phone']) ?></p><?php endif ?>
            <?php if (! empty($tenant['kra_pin'])): ?><p>SHOP PIN: <?= esc($tenant['kra_pin']) ?></p><?php endif ?>
            <?php if (! empty($tenant['ppb_license_no'])): ?><p>PPB LIC: <?= esc($tenant['ppb_license_no']) ?></p><?php endif ?>
        </div>

        <div class="rule"></div>
        <h1>Sales receipt</h1>
        <div class="rule"></div>
        <div class="summary-row"><span>RECEIPT NO:</span><strong><?= esc($sale['receipt_no']) ?></strong></div>
        <div class="summary-row"><span>DATE:</span><span><?= esc(date('d/m/Y', strtotime($sale['created_at']))) ?></span></div>
        <div class="summary-row"><span>TIME:</span><span><?= esc(date('H:i:s', strtotime($sale['created_at']))) ?></span></div>
        <?php if (! empty($sale['customer_name'])): ?><div class="summary-row"><span>CUSTOMER:</span><span><?= esc($sale['customer_name']) ?></span></div><?php endif ?>
        <?php if (! empty($sale['customer_phone'])): ?><div class="summary-row"><span>PHONE:</span><span><?= esc($sale['customer_phone']) ?></span></div><?php endif ?>

        <div class="rule"></div>
        <table>
            <thead>
            <tr>
                <th class="qty">QTY</th>
                <th class="item">ITEM</th>
                <th class="number unit-price">PRICE</th>
                <th class="number amount">TOTAL</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($items as $item): ?>
                <tr>
                    <td><?= (int) $item['qty'] ?></td>
                    <td><?= esc($item['product_name']) ?></td>
                    <td class="number"><?= esc(money($item['unit_price'], false)) ?></td>
                    <td class="number"><?= esc(money($item['line_total'], false)) ?></td>
                </tr>
            <?php endforeach ?>
            </tbody>
        </table>
        <div class="rule"></div>
        <div class="summary-row"><span>ITEMS:</span><span><?= count($items) ?></span></div>
        <div class="summary-row"><span>SUBTOTAL</span><span><?= esc(money($sale['subtotal'])) ?></span></div>
        <?php if ((float) $sale['discount'] > 0): ?>
            <div class="summary-row"><span>DISCOUNT</span><span>-<?= esc(money($sale['discount'])) ?></span></div>
        <?php endif ?>
        <div class="summary-row grand-total"><span>TOTAL</span><span><?= esc(money($sale['total'])) ?></span></div>
        <div class="summary-row"><span>PAYMENT</span><span><?= esc(strtoupper($sale['payment_method'])) ?></span></div>
        <?php if (! empty($sale['payment_ref'])): ?><div class="summary-row"><span>REFERENCE</span><span><?= esc($sale['payment_ref']) ?></span></div><?php endif ?>
        <?php if ($sale['amount_tendered'] !== null): ?><div class="summary-row"><span>AMOUNT PAID</span><span><?= esc(money($sale['amount_tendered'])) ?></span></div><?php endif ?>
        <?php if ($sale['change_due'] !== null): ?><div class="summary-row"><span>CHANGE</span><span><?= esc(money($sale['change_due'])) ?></span></div><?php endif ?>

        <?php if (! empty($tenant['receipt_payment_details'])): ?>
            <div class="rule"></div>
            <div class="payment-details center"><?= nl2br(esc($tenant['receipt_payment_details'])) ?></div>
        <?php endif ?>
        <?php if (! empty($tenant['receipt_footer'])): ?>
            <div class="rule"></div>
            <div class="center"><?= esc($tenant['receipt_footer']) ?></div>
        <?php endif ?>
        <div class="rule"></div>
        <div class="center marker">*** END OF RECEIPT ***</div>
    </main>
    <script>
        window.addEventListener('load', () => window.print(), { once: true });
    </script>
</body>
</html>
