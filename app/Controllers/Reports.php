<?php

namespace App\Controllers;

use App\Libraries\ReportExporter;
use App\Libraries\ReportService;
use App\Libraries\StockService;
use App\Libraries\TenantContext;
use App\Models\ProductModel;
use CodeIgniter\Exceptions\PageNotFoundException;

/**
 * Reports (doc 10.6). Every report renders on screen and exports to Excel (?format=xlsx)
 * and PDF (?format=pdf). Branch: managers locked to theirs; owners ?branch=all|id.
 */
class Reports extends BaseController
{
    public const REPORTS = [
        'daily-sales'     => ['Daily sales summary', 'Totals by cashier and payment method, plus top sellers.', 'calendar-check', true],
        'sales'           => ['Sales list', 'Every receipt in a date range, with profit.', 'receipt', true],
        'stock-valuation' => ['Stock valuation', 'Stock on hand valued at cost and at selling price.', 'cash-stack', false],
        'expiry'          => ['Expiry report', 'Batches with stock that are expired or expiring soon.', 'hourglass-split', false],
        'low-stock'       => ['Low-stock report', 'Products at or below reorder level, with reorder suggestions.', 'exclamation-triangle', false],
        'movements'       => ['Stock movement history', 'Every stock change for one product (audit trail).', 'arrow-left-right', true],
    ];

    private ReportService $reports;

    public function __construct()
    {
        $this->reports = new ReportService();
    }

    public function index()
    {
        return view('reports/index', [
            'title'   => 'Reports',
            'active'  => 'reports',
            'reports' => self::REPORTS,
        ]);
    }

    public function show(string $key)
    {
        if (! isset(self::REPORTS[$key])) {
            throw PageNotFoundException::forPageNotFound();
        }

        $branchId = $this->reportBranchId();
        $today    = date('Y-m-d');
        $from     = $this->dateParam('from', $key === 'movements' ? date('Y-m-d', strtotime('-30 days')) : $today);
        $to       = $this->dateParam('to', $today);
        if ($to < $from) {
            [$from, $to] = [$to, $from];
        }

        $productId = null;
        $product   = null;
        $products  = [];
        if ($key === 'movements') {
            $products  = model(ProductModel::class)->select('id, name, generic_name')->orderBy('name')->findAll();
            $productId = (int) $this->request->getGet('product_id');
            $product   = $productId ? model(ProductModel::class)->find($productId) : null; // tenant-scoped
            if ($productId && $product === null) {
                throw PageNotFoundException::forPageNotFound();
            }
        }

        $report = $this->build($key, $from, $to, $branchId, $product);

        $format = $this->request->getGet('format');
        if (in_array($format, ['xlsx', 'pdf'], true)) {
            $exporter = new ReportExporter();
            $base     = $key . '-' . ($branchId ? 'branch' . $branchId : 'all') . '-' . (self::REPORTS[$key][3] ? $from . ($from !== $to ? '_' . $to : '') : $today);
            [$name, $bin] = $format === 'xlsx' ? $exporter->excel($report, $base) : $exporter->pdf($report, $base);

            return $this->response->download($name, $bin)->setFileName($name);
        }

        return view('reports/show', [
            'title'      => self::REPORTS[$key][0],
            'active'     => 'reports',
            'key'        => $key,
            'meta'       => self::REPORTS[$key],
            'report'     => ReportExporter::normalise($report),
            'from'       => $from,
            'to'         => $to,
            'branchId'   => $branchId,
            'canAll'     => ! TenantContext::restrictsBranch(),
            'branches'   => TenantContext::meta('branches', []),
            'products'   => $products,
            'productId'  => $productId,
        ]);
    }

    private function build(string $key, string $from, string $to, ?int $branchId, ?array $product): array
    {
        $tenant      = current_tenant() ?? [];
        $branchLabel = $this->branchLabel($branchId);
        $period      = $from === $to ? nice_date($from) : nice_date($from) . ' – ' . nice_date($to);

        switch ($key) {
            case 'daily-sales':
                $k = $this->reports->salesKpis($from, $to, $branchId);
                $byCashier = $this->reports->salesByCashier($from, $to, $branchId);
                $byMethod  = $this->reports->salesByPaymentMethod($from, $to, $branchId);
                $top       = $this->reports->topSellers($from, $to, $branchId);

                return [
                    'title'    => 'Daily sales summary',
                    'subtitle' => $branchLabel . ' · ' . $period,
                    'tables'   => [
                        [
                            'title'   => 'Summary',
                            'columns' => ['metric' => 'Metric', 'value' => 'Value'],
                            'rows'    => [
                                ['metric' => 'Completed transactions', 'value' => number_format($k['transactions'])],
                                ['metric' => 'Total sales (KES)', 'value' => money($k['total'], false)],
                                ['metric' => 'Discounts given (KES)', 'value' => money($k['discount'], false)],
                                ['metric' => 'Gross profit (KES)', 'value' => money($k['profit'], false)],
                                ['metric' => 'Voided sales (excluded)', 'value' => number_format($k['voided'])],
                            ],
                        ],
                        [
                            'title'   => 'By cashier',
                            'columns' => ['cashier' => 'Cashier', 'transactions' => 'Transactions', 'discount' => 'Discount', 'total' => 'Sales', 'profit' => 'Profit'],
                            'formats' => ['transactions' => 'int', 'discount' => 'money', 'total' => 'money', 'profit' => 'money'],
                            'rows'    => $byCashier,
                            'totals'  => $this->totals($byCashier, ['transactions', 'discount', 'total', 'profit'], 'cashier'),
                        ],
                        [
                            'title'   => 'By payment method',
                            'columns' => ['method' => 'Method', 'transactions' => 'Transactions', 'total' => 'Sales'],
                            'formats' => ['transactions' => 'int', 'total' => 'money'],
                            'rows'    => $byMethod,
                            'totals'  => $this->totals($byMethod, ['transactions', 'total'], 'method'),
                        ],
                        [
                            'title'   => 'Top sellers',
                            'columns' => ['product' => 'Product', 'unit' => 'Unit', 'qty' => 'Qty sold', 'revenue' => 'Revenue', 'gross_profit' => 'Gross profit'],
                            'formats' => ['qty' => 'int', 'revenue' => 'money', 'gross_profit' => 'money'],
                            'rows'    => $top,
                        ],
                    ],
                ];

            case 'sales':
                $rows      = $this->reports->salesList($from, $to, $branchId);
                $completed = array_filter($rows, static fn ($r) => $r['status'] === 'completed');

                return [
                    'title'    => 'Sales list',
                    'subtitle' => $branchLabel . ' · ' . $period . ' · voided sales shown but not totalled',
                    'columns'  => array_merge(
                        ['receipt_no' => 'Receipt', 'created_at' => 'Date/time'],
                        $branchId ? [] : ['branch_name' => 'Branch'],
                        ['cashier' => 'Cashier', 'method' => 'Payment', 'discount' => 'Discount', 'total' => 'Total', 'profit' => 'Profit', 'status' => 'Status'],
                    ),
                    'formats' => ['created_at' => 'datetime', 'discount' => 'money', 'total' => 'money', 'profit' => 'money'],
                    'rows'    => $rows,
                    'totals'  => $this->totals(array_values($completed), ['discount', 'total', 'profit'], 'receipt_no'),
                ];

            case 'stock-valuation':
                $rows = $this->reports->stockValuation($branchId);

                return [
                    'title'    => 'Stock valuation',
                    'subtitle' => $branchLabel . ' · as at ' . date('d M Y H:i'),
                    'columns'  => ['product' => 'Product', 'generic_name' => 'Generic', 'unit' => 'Unit', 'qty' => 'Qty on hand', 'expired_qty' => 'of which expired', 'cost_value' => 'Value at cost', 'selling_price' => 'Selling price', 'retail_value' => 'Value at selling price'],
                    'formats'  => ['qty' => 'int', 'expired_qty' => 'int', 'cost_value' => 'money', 'selling_price' => 'money', 'retail_value' => 'money'],
                    'rows'     => $rows,
                    'totals'   => $this->totals($rows, ['qty', 'expired_qty', 'cost_value', 'retail_value'], 'product'),
                ];

            case 'expiry':
                $rows   = $this->reports->expiringBatches($branchId, (int) ($tenant['expiry_watch_days'] ?? 90));
                $labels = ['expired' => 'Expired', 'critical' => 'Critical', 'warning' => 'Warning', 'watch' => 'Watch', 'ok' => 'OK'];
                foreach ($rows as &$r) {
                    $r['status']    = $labels[StockService::expiryStatus($r['expiry_date'], $tenant)];
                    $r['days_left'] = days_to($r['expiry_date']);
                }
                unset($r);

                return [
                    'title'    => 'Expiry report',
                    'subtitle' => $branchLabel . ' · expired or expiring within ' . (int) ($tenant['expiry_watch_days'] ?? 90) . ' days · as at ' . nice_date(date('Y-m-d')),
                    'columns'  => array_merge(
                        ['product_name' => 'Product', 'batch_no' => 'Batch', 'expiry_date' => 'Expiry', 'days_left' => 'Days left', 'status' => 'Status', 'qty_on_hand' => 'Qty', 'value_at_cost' => 'Value at cost'],
                        $branchId ? [] : ['branch_name' => 'Branch'],
                        ['supplier_name' => 'Supplier'],
                    ),
                    'formats' => ['expiry_date' => 'date', 'qty_on_hand' => 'int', 'value_at_cost' => 'money'],
                    'rows'    => $rows,
                    'totals'  => $this->totals($rows, ['qty_on_hand', 'value_at_cost'], 'product_name'),
                ];

            case 'low-stock':
                $rows = $this->reports->lowStock($branchId);

                return [
                    'title'    => 'Low-stock report',
                    'subtitle' => $branchLabel . ' · sellable (non-expired) stock at or below reorder level · ' . nice_date(date('Y-m-d')),
                    'columns'  => ['name' => 'Product', 'generic_name' => 'Generic', 'category' => 'Category', 'unit' => 'Unit', 'stock' => 'In stock', 'reorder_level' => 'Reorder level', 'suggested_qty' => 'Suggested order'],
                    'formats'  => ['stock' => 'int', 'reorder_level' => 'int', 'suggested_qty' => 'int'],
                    'rows'     => $rows,
                ];

            case 'movements':
                $rows = $product ? $this->reports->movements((int) $product['id'], $from, $to, $branchId) : [];
                $types = ['purchase' => 'Stock in', 'sale' => 'Sale', 'void_return' => 'Void return', 'adjustment' => 'Adjustment', 'write_off' => 'Write-off', 'transfer_out' => 'Transfer out', 'transfer_in' => 'Transfer in'];
                foreach ($rows as &$r) {
                    $r['type_label'] = $types[$r['type']] ?? $r['type'];
                    $r['ref']        = $r['receipt_no'] ?? '';
                }
                unset($r);

                return [
                    'title'    => 'Stock movement history' . ($product ? ': ' . $product['name'] : ''),
                    'subtitle' => $branchLabel . ' · ' . $period . ($product ? '' : ' · choose a product'),
                    'columns'  => array_merge(
                        ['created_at' => 'Date/time', 'type_label' => 'Type', 'batch_no' => 'Batch', 'qty' => 'Qty', 'balance_after' => 'Batch balance'],
                        $branchId ? [] : ['branch_name' => 'Branch'],
                        ['ref' => 'Receipt', 'reason' => 'Reason', 'user_name' => 'By'],
                    ),
                    'formats' => ['created_at' => 'datetime', 'qty' => 'int', 'balance_after' => 'int'],
                    'rows'    => $rows,
                ];
        }

        throw PageNotFoundException::forPageNotFound();
    }

    /** Sums numeric columns; puts "Total" in $labelKey. */
    private function totals(array $rows, array $keys, string $labelKey): ?array
    {
        if ($rows === []) {
            return null;
        }
        $t = [$labelKey => 'Total'];
        foreach ($keys as $k) {
            $cents = 0;
            foreach ($rows as $r) {
                $cents += (int) round(((float) ($r[$k] ?? 0)) * 100);
            }
            $t[$k] = number_format($cents / 100, 2, '.', '');
        }

        return $t;
    }

    private function branchLabel(?int $branchId): string
    {
        if ($branchId === null) {
            return 'All branches';
        }
        foreach (TenantContext::meta('branches', []) as $b) {
            if ((int) $b['id'] === $branchId) {
                return 'Branch: ' . $b['name'];
            }
        }

        return 'Branch #' . $branchId;
    }

    private function dateParam(string $name, string $default): string
    {
        $v = (string) $this->request->getGet($name);
        $d = \DateTime::createFromFormat('!Y-m-d', $v);

        return ($d && $d->format('Y-m-d') === $v) ? $v : $default;
    }
}
