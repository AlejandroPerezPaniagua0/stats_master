<?php

declare(strict_types=1);

namespace StatsMaster\Infrastructure\Repository;

use StatsMaster\Domain\Entity\RevenueMetrics;
use StatsMaster\Domain\Repository\RevenueRepositoryInterface;
use StatsMaster\Domain\ValueObject\DateRange;

final class MySQLRevenueRepository implements RevenueRepositoryInterface
{
    private function db(): \Db
    {
        return \Db::getInstance(_PS_USE_SQL_SLAVE_);
    }

    public function getRevenueMetrics(DateRange $dateRange): RevenueMetrics
    {
        $prefix = _DB_PREFIX_;
        $from = pSQL($dateRange->getFromString()) . ' 00:00:00';
        $to = pSQL($dateRange->getToString()) . ' 23:59:59';

        // Aggregate stats
        $sql = "
            SELECT
                COALESCE(SUM(o.total_paid_tax_incl), 0)    AS total_revenue,
                COALESCE(AVG(o.total_paid_tax_incl), 0)    AS avg_order_value,
                COUNT(DISTINCT o.id_order)                  AS total_orders,
                COUNT(DISTINCT o.id_customer)               AS total_customers
            FROM `{$prefix}orders` o
            INNER JOIN `{$prefix}order_state` os ON os.id_order_state = o.current_state
            WHERE (o.valid = 1 OR os.paid = 1)
                AND o.date_add BETWEEN '{$from}' AND '{$to}'
        ";
        $stats = $this->db()->getRow($sql);

        // New vs returning
        $newSql = "
            SELECT COUNT(DISTINCT o.id_customer) AS new_customers
            FROM `{$prefix}orders` o
            INNER JOIN `{$prefix}order_state` os ON os.id_order_state = o.current_state
            WHERE (o.valid = 1 OR os.paid = 1)
                AND o.date_add BETWEEN '{$from}' AND '{$to}'
                AND o.id_customer NOT IN (
                    SELECT DISTINCT id_customer
                    FROM `{$prefix}orders` prev
                    INNER JOIN `{$prefix}order_state` pos ON pos.id_order_state = prev.current_state
                    WHERE (prev.valid = 1 OR pos.paid = 1)
                        AND prev.date_add < '{$from}'
                )
        ";
        $newRow = $this->db()->getRow($newSql);
        $newCustomers = (int) ($newRow['new_customers'] ?? 0);
        $totalCustomers = (int) ($stats['total_customers'] ?? 0);
        $returningCustomers = max(0, $totalCustomers - $newCustomers);

        // Revenue by day
        $daySql = "
            SELECT
                DATE(o.date_add) AS day,
                SUM(o.total_paid_tax_incl) AS revenue,
                COUNT(DISTINCT o.id_order) AS orders
            FROM `{$prefix}orders` o
            INNER JOIN `{$prefix}order_state` os ON os.id_order_state = o.current_state
            WHERE (o.valid = 1 OR os.paid = 1)
                AND o.date_add BETWEEN '{$from}' AND '{$to}'
            GROUP BY DATE(o.date_add)
            ORDER BY day ASC
        ";
        $dayRows = $this->db()->executeS($daySql);
        $revenueByDay = is_array($dayRows) ? array_map(fn($r) => [
            'day' => $r['day'],
            'revenue' => round((float) $r['revenue'], 2),
            'orders' => (int) $r['orders'],
        ], $dayRows) : [];

        return new RevenueMetrics(
            totalRevenue: (float) ($stats['total_revenue'] ?? 0),
            averageOrderValue: (float) ($stats['avg_order_value'] ?? 0),
            totalOrders: (int) ($stats['total_orders'] ?? 0),
            totalCustomers: $totalCustomers,
            newCustomers: $newCustomers,
            returningCustomers: $returningCustomers,
            revenueByDay: $revenueByDay,
        );
    }
}
