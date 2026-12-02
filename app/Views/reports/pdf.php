<?php

use App\Libraries\ReportExporter;

/** Standalone HTML for Dompdf. Vars: $report (normalised), $tenant, $printed */
?>
<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: "DejaVu Sans", sans-serif; font-size: 9px; color: #111; }
        h1 { font-size: 15px; margin: 0 0 2px; color: #0F172A; }
        h2 { font-size: 11px; margin: 14px 0 4px; }
        .muted { color: #555; }
        table { width: 100%; border-collapse: collapse; margin-top: 4px; }
        th { background: #d1fae5; text-align: left; }
        th, td { border: 1px solid #ccc; padding: 3px 4px; }
        .r { text-align: right; }
        tfoot td { font-weight: bold; background: #f1f5f9; }
        .footer { margin-top: 14px; font-size: 8px; color: #777; }
    </style>
</head>
<body>
<div class="muted"><?= esc($tenant['name'] ?? '') ?></div>
<h1><?= esc($report['title']) ?></h1>
<div class="muted"><?= esc($report['subtitle']) ?></div>

<?php foreach ($report['tables'] as $t): ?>
    <?php if ($t['title']): ?><h2><?= esc($t['title']) ?></h2><?php endif ?>
    <table>
        <thead>
        <tr>
            <?php foreach ($t['columns'] as $k => $label): ?>
                <th class="<?= in_array($t['formats'][$k] ?? '', ['money', 'int'], true) ? 'r' : '' ?>"><?= esc($label) ?></th>
            <?php endforeach ?>
        </tr>
        </thead>
        <tbody>
        <?php if ($t['rows'] === []): ?>
            <tr><td colspan="<?= count($t['columns']) ?>">No records</td></tr>
        <?php endif ?>
        <?php foreach ($t['rows'] as $row): ?>
            <tr>
                <?php foreach ($t['columns'] as $k => $label): $f = $t['formats'][$k] ?? null; ?>
                    <td class="<?= in_array($f, ['money', 'int'], true) ? 'r' : '' ?>"><?= esc(ReportExporter::display($row[$k] ?? null, $f)) ?></td>
                <?php endforeach ?>
            </tr>
        <?php endforeach ?>
        </tbody>
        <?php if ($t['totals']): ?>
            <tfoot>
            <tr>
                <?php foreach ($t['columns'] as $k => $label): $f = $t['formats'][$k] ?? null; ?>
                    <td class="<?= in_array($f, ['money', 'int'], true) ? 'r' : '' ?>"><?= esc(ReportExporter::display($t['totals'][$k] ?? null, in_array($f, ['money', 'int'], true) ? $f : null)) ?></td>
                <?php endforeach ?>
            </tr>
            </tfoot>
        <?php endif ?>
    </table>
<?php endforeach ?>

<div class="footer">Printed <?= esc($printed) ?> · Hesabu Pharmacy · myhesabu.co.ke</div>
</body>
</html>
