<?php

namespace App\Libraries;

use Dompdf\Dompdf;
use Dompdf\Options;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Generic report exporter (Excel via PhpSpreadsheet, PDF via Dompdf).
 *
 * Report shape:
 *   [
 *     'title' => string, 'subtitle' => string,
 *     'tables' => [ [ 'title' => ?string, 'columns' => [key => label],
 *                     'formats' => [key => 'money'|'int'|'date'|'datetime'],
 *                     'rows' => list<array>, 'totals' => ?array(key => value) ] ],
 *   ]
 * A single-table report may instead give columns/rows/totals/formats at the top level.
 */
class ReportExporter
{
    public static function normalise(array $report): array
    {
        if (! isset($report['tables'])) {
            $report['tables'] = [[
                'title'   => null,
                'columns' => $report['columns'] ?? [],
                'formats' => $report['formats'] ?? [],
                'rows'    => $report['rows'] ?? [],
                'totals'  => $report['totals'] ?? null,
            ]];
        }
        foreach ($report['tables'] as &$t) {
            $t += ['title' => null, 'formats' => [], 'rows' => [], 'totals' => null];
        }

        return $report + ['title' => 'Report', 'subtitle' => ''];
    }

    /** Formats a cell for display (HTML/PDF). */
    public static function display(mixed $value, ?string $format): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        return match ($format) {
            'money'    => Money::format($value, false),
            'int'      => number_format((int) $value),
            'date'     => date('d M Y', strtotime((string) $value)),
            'datetime' => date('d M Y H:i', strtotime((string) $value)),
            default    => (string) $value,
        };
    }

    /** @return array{0:string,1:string} [filename, binary xlsx] */
    public function excel(array $report, string $baseName): array
    {
        $report = self::normalise($report);
        $book   = new Spreadsheet();
        $sheet  = $book->getActiveSheet();
        $sheet->setTitle(mb_substr(preg_replace('/[\\\\\/\?\*\[\]:]/', '', $report['title']), 0, 31) ?: 'Report');

        $r = 1;
        $sheet->setCellValue([1, $r], $report['title']);
        $sheet->getStyle([1, $r])->getFont()->setBold(true)->setSize(14);
        $r++;
        if ($report['subtitle'] !== '') {
            $sheet->setCellValue([1, $r], $report['subtitle']);
            $r++;
        }
        $maxCols = 1;

        foreach ($report['tables'] as $t) {
            $r++;
            if ($t['title']) {
                $sheet->setCellValue([1, $r], $t['title']);
                $sheet->getStyle([1, $r])->getFont()->setBold(true)->setSize(12);
                $r++;
            }
            $keys    = array_keys($t['columns']);
            $maxCols = max($maxCols, count($keys));

            foreach (array_values($t['columns']) as $i => $label) {
                $sheet->setCellValue([$i + 1, $r], $label);
            }
            $sheet->getStyle([1, $r, count($keys), $r])->getFont()->setBold(true);
            $sheet->getStyle([1, $r, count($keys), $r])->getFill()->setFillType('solid')->getStartColor()->setRGB('D1FAE5');
            $r++;

            $rows = $t['rows'];
            if ($t['totals']) {
                $rows[] = $t['totals'] + ['__total' => true];
            }
            foreach ($rows as $row) {
                foreach ($keys as $i => $k) {
                    $this->writeCell($sheet, $i + 1, $r, $row[$k] ?? null, $t['formats'][$k] ?? null);
                }
                if (! empty($row['__total'])) {
                    $sheet->getStyle([1, $r, count($keys), $r])->getFont()->setBold(true);
                }
                $r++;
            }
            if ($t['rows'] === []) {
                $sheet->setCellValue([1, $r], 'No records');
                $r++;
            }
        }

        for ($c = 1; $c <= $maxCols; $c++) {
            $sheet->getColumnDimensionByColumn($c)->setAutoSize(true);
        }

        $tmp = tempnam(sys_get_temp_dir(), 'hx');
        (new Xlsx($book))->save($tmp);
        $bin = file_get_contents($tmp);
        @unlink($tmp);
        $book->disconnectWorksheets();

        return [$baseName . '.xlsx', $bin];
    }

    private function writeCell($sheet, int $col, int $row, mixed $value, ?string $format): void
    {
        if ($value === null || $value === '') {
            return;
        }

        switch ($format) {
            case 'money':
                $sheet->setCellValue([$col, $row], Money::toCents($value) / 100);
                $sheet->getStyle([$col, $row])->getNumberFormat()->setFormatCode('#,##0.00');
                break;

            case 'int':
                $sheet->setCellValue([$col, $row], (int) $value);
                $sheet->getStyle([$col, $row])->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_NUMBER);
                break;

            default:
                $sheet->setCellValueExplicit([$col, $row], self::display($value, $format), 's');
        }
    }

    /** @return array{0:string,1:string} [filename, binary pdf] */
    public function pdf(array $report, string $baseName): array
    {
        $report  = self::normalise($report);
        $maxCols = max(array_map(static fn ($t) => count($t['columns']), $report['tables']) ?: [1]);

        $options = new Options();
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans');

        $pdf = new Dompdf($options);
        $pdf->loadHtml(view('reports/pdf', [
            'report'  => $report,
            'tenant'  => current_tenant(),
            'printed' => date('d M Y H:i'),
        ]));
        $pdf->setPaper('A4', $maxCols > 6 ? 'landscape' : 'portrait');
        $pdf->render();

        return [$baseName . '.pdf', $pdf->output()];
    }
}
