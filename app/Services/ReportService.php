<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

class ReportService
{
    public function getOverview(string $fromDate, string $toDate, bool $fullAccess = true): array
    {
        $pdo = Database::connection();
        $fromUtc = $fromDate . ' 00:00:00';
        $toUtc = $toDate . ' 23:59:59';

        $kpiStmt = $pdo->prepare(
            "SELECT
                COUNT(*) AS total_orders,
                SUM(CASE WHEN order_status = 'cancelled' THEN 1 ELSE 0 END) AS cancelled_orders,
                SUM(CASE WHEN payment_status = 'paid' AND order_status != 'cancelled' THEN 1 ELSE 0 END) AS paid_orders,
                COALESCE(SUM(CASE WHEN payment_status = 'paid' AND order_status != 'cancelled' THEN total_amount ELSE 0 END), 0) AS paid_revenue,
                COALESCE(SUM(CASE WHEN order_status != 'cancelled' THEN total_amount ELSE 0 END), 0) AS gross_order_value,
                COALESCE(SUM(CASE WHEN payment_status = 'paid' AND order_status != 'cancelled' THEN tax_amount ELSE 0 END), 0) AS total_vat
             FROM orders
             WHERE created_at BETWEEN ? AND ?"
        );
        $kpiStmt->execute([$fromUtc, $toUtc]);
        $kpis = $kpiStmt->fetch() ?: [];

        $refundStmt = $pdo->prepare(
            "SELECT COUNT(*) AS refund_count, COALESCE(SUM(amount), 0) AS refund_total
             FROM refunds
             WHERE status = 'completed' AND created_at BETWEEN ? AND ?"
        );
        $refundStmt->execute([$fromUtc, $toUtc]);
        $refunds = $refundStmt->fetch() ?: ['refund_count' => 0, 'refund_total' => 0];

        $lowStock = $pdo->query(
            "SELECT inv.variant_id, pv.sku, p.name AS product_name, s.name AS size_name, cl.name AS color_name,
                    inv.on_hand, inv.reserved, (inv.on_hand - inv.reserved) AS available, inv.min_stock
             FROM inventory inv
             INNER JOIN product_variants pv ON pv.id = inv.variant_id
             INNER JOIN products p ON p.id = pv.product_id
             INNER JOIN sizes s ON s.id = pv.size_id
             INNER JOIN colors cl ON cl.id = pv.color_id
             WHERE (inv.on_hand - inv.reserved) <= inv.min_stock
             ORDER BY available ASC LIMIT 15"
        )->fetchAll();

        $topStmt = $pdo->prepare(
            "SELECT oi.sku, oi.product_name, SUM(oi.quantity) AS units_sold, SUM(oi.total_price) AS revenue
             FROM order_items oi
             INNER JOIN orders o ON o.id = oi.order_id
             WHERE o.order_status != 'cancelled' AND o.created_at BETWEEN ? AND ?
             GROUP BY oi.sku, oi.product_name
             ORDER BY units_sold DESC LIMIT 8"
        );
        $topStmt->execute([$fromUtc, $toUtc]);
        $topProducts = $topStmt->fetchAll();

        $dailySeries = [];
        $paymentBreakdown = [];
        if ($fullAccess) {
            $dailyStmt = $pdo->prepare(
                "SELECT DATE(created_at) AS day, COUNT(*) AS orders_count,
                        COALESCE(SUM(CASE WHEN order_status != 'cancelled' THEN total_amount ELSE 0 END), 0) AS revenue
                 FROM orders
                 WHERE created_at BETWEEN ? AND ?
                 GROUP BY DATE(created_at)
                 ORDER BY day ASC"
            );
            $dailyStmt->execute([$fromUtc, $toUtc]);
            $dailySeries = $dailyStmt->fetchAll();

            $pmStmt = $pdo->prepare(
                "SELECT payment_method, COUNT(*) AS cnt, COALESCE(SUM(total_amount), 0) AS total
                 FROM orders
                 WHERE order_status != 'cancelled' AND created_at BETWEEN ? AND ?
                 GROUP BY payment_method"
            );
            $pmStmt->execute([$fromUtc, $toUtc]);
            $paymentBreakdown = $pmStmt->fetchAll();
        }

        return [
            'from' => $fromDate,
            'to' => $toDate,
            'kpis' => $kpis,
            'refunds' => $refunds,
            'low_stock' => $lowStock,
            'top_products' => $topProducts,
            'daily_series' => $dailySeries,
            'payment_breakdown' => $paymentBreakdown,
            'full_access' => $fullAccess,
        ];
    }
}
