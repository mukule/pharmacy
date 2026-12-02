<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;

/**
 * All dashboard / report / alert queries.
 *
 * Every query filters tenant_id = TenantContext::tenantId() explicitly, and the
 * branch when one is given ($branchId = null means "all branches of the tenant",
 * which controllers only allow for owners).
 *
 * Expiry rule: expired = expiry_date <= today; sellable = expiry_date > today.
 * "today" comes from PHP (Africa/Nairobi), never CURDATE().
 */
class ReportService
{
    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    private function tid(): int
    {
        return TenantContext::tenantId();
    }

    private static function today(): string
    {
        return date('Y-m-d');
    }

    /** [sqlFragment, params] for an optional branch filter on a table alias. */
    private function branchCond(?int $branchId, string $alias): array
    {
        return $branchId ? [" AND {$alias}.branch_id = ?", [$branchId]] : ['', []];
    }

    private static function range(string $from, string $to): array
    {
        return [$from . ' 00:00:00', $to . ' 23:59:59'];
    }

    // ------------------------------------------------------------------
    // Dashboard
    // ------------------------------------------------------------------

    /** Sales KPIs for a date range (completed sales only); optional cashier filter. */
    public function salesKpis(string $from, string $to, ?int $branchId, ?int $cashierId = null): array
    {
        [$bSql, $bParams] = $this->branchCond($branchId, 's');
        $cSql             = $cashierId ? ' AND s.cashier_id = ?' : '';
        $params           = array_merge([$this->tid()], self::range($from, $to), $bParams, $cashierId ? [$cashierId] : []);

        $row = $this->db->query(
            "SELECT
                COALESCE(SUM(CASE WHEN s.status = 'completed' THEN s.total END), 0)                  AS total,
                COALESCE(SUM(CASE WHEN s.status = 'completed' THEN s.total - s.cost_total END), 0)  AS profit,
                COALESCE(SUM(CASE WHEN s.status = 'completed' THEN s.discount END), 0)               AS discount,
                SUM(s.status = 'completed') AS transactions,
                SUM(s.status = 'voided')    AS voided
             FROM sales s
             WHERE s.tenant_id = ? AND s.created_at BETWEEN ? AND ?{$bSql}{$cSql}",
            $params,
        )->getRowArray();

        return [
            'total'        => $row['total'] ?? '0.00',
            'profit'       => $row['profit'] ?? '0.00',
            'discount'     => $row['discount'] ?? '0.00',
            'transactions' => (int) ($row['transactions'] ?? 0),
            'voided'       => (int) ($row['voided'] ?? 0),
        ];
    }

    /** Daily completed sales totals for the last $days days (zero-filled). */
    public function dailyTrend(int $days, ?int $branchId, ?int $cashierId = null): array
    {
        $from = date('Y-m-d', strtotime('-' . ($days - 1) . ' days'));
        $to   = self::today();
        [$bSql, $bParams] = $this->branchCond($branchId, 's');
        $cSql             = $cashierId ? ' AND s.cashier_id = ?' : '';

        $rows = $this->db->query(
            "SELECT DATE(s.created_at) AS d, SUM(s.total) AS total, COUNT(*) AS n
             FROM sales s
             WHERE s.tenant_id = ? AND s.status = 'completed' AND s.created_at BETWEEN ? AND ?{$bSql}{$cSql}
             GROUP BY DATE(s.created_at)",
            array_merge([$this->tid()], self::range($from, $to), $bParams, $cashierId ? [$cashierId] : []),
        )->getResultArray();
        $byDay = array_column($rows, null, 'd');

        $out = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $d     = date('Y-m-d', strtotime("-{$i} days"));
            $out[] = ['date' => $d, 'total' => (float) ($byDay[$d]['total'] ?? 0), 'count' => (int) ($byDay[$d]['n'] ?? 0)];
        }

        return $out;
    }

    /**
     * Batches with stock whose expiry_date <= today + $withinDays.
     * $includeExpired=false returns only not-yet-expired batches.
     */
    public function expiringBatches(?int $branchId, int $withinDays, bool $includeExpired = true, bool $onlyExpired = false, ?int $limit = null): array
    {
        [$bSql, $bParams] = $this->branchCond($branchId, 'b');
        $today            = self::today();
        $until            = date('Y-m-d', strtotime("+{$withinDays} days"));

        $cond   = $onlyExpired ? 'b.expiry_date <= ?' : ($includeExpired ? 'b.expiry_date <= ?' : 'b.expiry_date > ? AND b.expiry_date <= ?');
        $params = $onlyExpired ? [$today] : ($includeExpired ? [$until] : [$today, $until]);

        $sql = "SELECT b.id, b.batch_no, b.expiry_date, b.qty_on_hand, b.cost_price, b.branch_id,
                       (b.qty_on_hand * b.cost_price) AS value_at_cost,
                       p.id AS product_id, p.name AS product_name, p.generic_name, p.unit,
                       br.name AS branch_name, sup.name AS supplier_name
                FROM batches b
                JOIN products p  ON p.id = b.product_id AND p.tenant_id = b.tenant_id
                JOIN branches br ON br.id = b.branch_id AND br.tenant_id = b.tenant_id
                LEFT JOIN suppliers sup ON sup.id = b.supplier_id AND sup.tenant_id = b.tenant_id
                WHERE b.tenant_id = ? AND b.qty_on_hand > 0 AND {$cond}{$bSql}
                ORDER BY b.expiry_date ASC, p.name ASC"
            . ($limit ? ' LIMIT ' . (int) $limit : '');

        return $this->db->query($sql, array_merge([$this->tid()], $params, $bParams))->getResultArray();
    }

    /**
     * Active products whose sellable (non-expired) stock is at or below reorder level.
     * Adds `suggested_qty` = max(reorder_level*2 - stock, reorder_level).
     */
    public function lowStock(?int $branchId, ?int $limit = null): array
    {
        $bSql    = $branchId ? ' AND b.branch_id = ?' : '';
        $params  = array_merge([self::today()], $branchId ? [$branchId] : [], [$this->tid()]);

        $sql = "SELECT * FROM (
                    SELECT p.id, p.name, p.generic_name, p.category, p.unit, p.reorder_level, p.selling_price,
                           COALESCE((SELECT SUM(b.qty_on_hand) FROM batches b
                                     WHERE b.tenant_id = p.tenant_id AND b.product_id = p.id
                                       AND b.qty_on_hand > 0 AND b.expiry_date > ?{$bSql}), 0) AS stock
                    FROM products p
                    WHERE p.tenant_id = ? AND p.is_active = 1
                ) x
                WHERE x.stock <= x.reorder_level
                ORDER BY x.stock ASC, x.name ASC"
            . ($limit ? ' LIMIT ' . (int) $limit : '');

        $rows = $this->db->query($sql, $params)->getResultArray();
        foreach ($rows as &$r) {
            $r['suggested_qty'] = max((int) $r['reorder_level'] * 2 - (int) $r['stock'], (int) $r['reorder_level']);
        }

        return $rows;
    }

    // ------------------------------------------------------------------
    // Reports
    // ------------------------------------------------------------------

    public function salesByCashier(string $from, string $to, ?int $branchId): array
    {
        [$bSql, $bParams] = $this->branchCond($branchId, 's');

        return $this->db->query(
            "SELECT COALESCE(sp.full_name, CONCAT('User #', s.cashier_id)) AS cashier,
                    COUNT(*) AS transactions, SUM(s.discount) AS discount, SUM(s.total) AS total,
                    SUM(s.total - s.cost_total) AS profit
             FROM sales s
             LEFT JOIN staff_profiles sp ON sp.user_id = s.cashier_id AND sp.tenant_id = s.tenant_id
             WHERE s.tenant_id = ? AND s.status = 'completed' AND s.created_at BETWEEN ? AND ?{$bSql}
             GROUP BY s.cashier_id, sp.full_name
             ORDER BY total DESC",
            array_merge([$this->tid()], self::range($from, $to), $bParams),
        )->getResultArray();
    }

    public function salesByPaymentMethod(string $from, string $to, ?int $branchId): array
    {
        [$bSql, $bParams] = $this->branchCond($branchId, 's');
        $rows             = $this->db->query(
            "SELECT s.payment_method, COUNT(*) AS transactions, SUM(s.total) AS total
             FROM sales s
             WHERE s.tenant_id = ? AND s.status = 'completed' AND s.created_at BETWEEN ? AND ?{$bSql}
             GROUP BY s.payment_method
             ORDER BY total DESC",
            array_merge([$this->tid()], self::range($from, $to), $bParams),
        )->getResultArray();

        foreach ($rows as &$r) {
            $r['method'] = SaleService::PAYMENT_METHODS[$r['payment_method']] ?? $r['payment_method'];
        }

        return $rows;
    }

    public function topSellers(string $from, string $to, ?int $branchId, int $limit = 20): array
    {
        [$bSql, $bParams] = $this->branchCond($branchId, 's');

        return $this->db->query(
            "SELECT p.name AS product, p.unit, SUM(si.qty) AS qty, SUM(si.line_total) AS revenue,
                    SUM(si.line_total - si.cost_total) AS gross_profit
             FROM sale_items si
             JOIN sales s    ON s.id = si.sale_id AND s.tenant_id = si.tenant_id
             JOIN products p ON p.id = si.product_id AND p.tenant_id = si.tenant_id
             WHERE si.tenant_id = ? AND s.status = 'completed' AND s.created_at BETWEEN ? AND ?{$bSql}
             GROUP BY si.product_id, p.name, p.unit
             ORDER BY revenue DESC
             LIMIT " . (int) $limit,
            array_merge([$this->tid()], self::range($from, $to), $bParams),
        )->getResultArray();
    }

    public function salesList(string $from, string $to, ?int $branchId): array
    {
        [$bSql, $bParams] = $this->branchCond($branchId, 's');
        $rows             = $this->db->query(
            "SELECT s.id, s.receipt_no, s.created_at, br.name AS branch_name,
                    COALESCE(sp.full_name, CONCAT('User #', s.cashier_id)) AS cashier,
                    s.payment_method, s.subtotal, s.discount, s.total, s.cost_total,
                    (s.total - s.cost_total) AS profit, s.status
             FROM sales s
             JOIN branches br ON br.id = s.branch_id AND br.tenant_id = s.tenant_id
             LEFT JOIN staff_profiles sp ON sp.user_id = s.cashier_id AND sp.tenant_id = s.tenant_id
             WHERE s.tenant_id = ? AND s.created_at BETWEEN ? AND ?{$bSql}
             ORDER BY s.created_at ASC",
            array_merge([$this->tid()], self::range($from, $to), $bParams),
        )->getResultArray();

        foreach ($rows as &$r) {
            $r['method'] = SaleService::PAYMENT_METHODS[$r['payment_method']] ?? $r['payment_method'];
            if ($r['status'] === 'voided') {
                $r['profit'] = '0.00';
            }
        }

        return $rows;
    }

    /** Per-product valuation of all stock on hand (including expired, which is still on the shelf). */
    public function stockValuation(?int $branchId): array
    {
        $bSql  = $branchId ? ' AND b.branch_id = ?' : '';
        $today = self::today();

        return $this->db->query(
            "SELECT p.name AS product, p.generic_name, p.category, p.unit, p.selling_price,
                    SUM(b.qty_on_hand) AS qty,
                    SUM(CASE WHEN b.expiry_date <= ? THEN b.qty_on_hand ELSE 0 END) AS expired_qty,
                    SUM(b.qty_on_hand * b.cost_price) AS cost_value,
                    SUM(b.qty_on_hand) * p.selling_price AS retail_value
             FROM batches b
             JOIN products p ON p.id = b.product_id AND p.tenant_id = b.tenant_id
             WHERE b.tenant_id = ? AND b.qty_on_hand > 0{$bSql}
             GROUP BY p.id, p.name, p.generic_name, p.category, p.unit, p.selling_price
             ORDER BY p.name",
            array_merge([$today, $this->tid()], $branchId ? [$branchId] : []),
        )->getResultArray();
    }

    /** Movement history for one product (product ownership is checked by the caller). */
    public function movements(int $productId, string $from, string $to, ?int $branchId): array
    {
        [$bSql, $bParams] = $this->branchCond($branchId, 'm');

        return $this->db->query(
            "SELECT m.created_at, m.type, m.qty, m.balance_after, m.reason, m.reference_type, m.reference_id,
                    b.batch_no, b.expiry_date, br.name AS branch_name,
                    COALESCE(sp.full_name, '') AS user_name,
                    CASE WHEN m.reference_type = 'sale' THEN s.receipt_no ELSE NULL END AS receipt_no
             FROM stock_movements m
             JOIN batches b   ON b.id = m.batch_id AND b.tenant_id = m.tenant_id
             JOIN branches br ON br.id = m.branch_id AND br.tenant_id = m.tenant_id
             LEFT JOIN staff_profiles sp ON sp.user_id = m.user_id AND sp.tenant_id = m.tenant_id
             LEFT JOIN sales s ON s.id = m.reference_id AND m.reference_type = 'sale' AND s.tenant_id = m.tenant_id
             WHERE m.tenant_id = ? AND m.product_id = ? AND m.created_at BETWEEN ? AND ?{$bSql}
             ORDER BY m.created_at ASC, m.id ASC",
            array_merge([$this->tid(), $productId], self::range($from, $to), $bParams),
        )->getResultArray();
    }
}
