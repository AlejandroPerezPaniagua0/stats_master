<?php

declare(strict_types=1);

namespace StatsMaster\Infrastructure\Repository;

use StatsMaster\Domain\Entity\HeatmapCell;
use StatsMaster\Domain\Repository\HeatmapRepositoryInterface;

final class MySQLHeatmapRepository implements HeatmapRepositoryInterface
{
    private function db(): \Db
    {
        return \Db::getInstance(_PS_USE_SQL_SLAVE_);
    }

    /**
     * Build heatmap cells:
     *  X-axis = month of last purchase
     *  Y-axis = frequency bucket (number of orders)
     */
    public function getHeatmapData(int $monthsBack = 12): array
    {
        $prefix = _DB_PREFIX_;
        $since = date('Y-m-d', strtotime("-{$monthsBack} months"));

        $sql = "
            SELECT
                DATE_FORMAT(last_order, '%Y-%m')          AS `month`,
                CASE
                    WHEN total_orders = 1          THEN '1 order'
                    WHEN total_orders BETWEEN 2 AND 3 THEN '2-3 orders'
                    WHEN total_orders BETWEEN 4 AND 6 THEN '4-6 orders'
                    WHEN total_orders BETWEEN 7 AND 10 THEN '7-10 orders'
                    ELSE '10+ orders'
                END                                       AS frequency_bucket,
                COUNT(*)                                  AS customer_count,
                COALESCE(AVG(total_spent), 0)             AS avg_spent
            FROM (
                SELECT
                    o.id_customer,
                    MAX(o.date_add)               AS last_order,
                    COUNT(DISTINCT o.id_order)    AS total_orders,
                    SUM(o.total_paid_tax_incl)    AS total_spent
                FROM `{$prefix}orders` o
                INNER JOIN `{$prefix}order_state` os ON os.id_order_state = o.current_state
                WHERE (o.valid = 1 OR os.paid = 1)
                    AND o.date_add >= '{$since}'
                GROUP BY o.id_customer
            ) AS customer_data
            GROUP BY `month`, frequency_bucket
            ORDER BY `month` ASC,
                FIELD(frequency_bucket, '1 order', '2-3 orders', '4-6 orders', '7-10 orders', '10+ orders')
        ";

        $rows = $this->db()->executeS($sql);
        if (!is_array($rows)) {
            return [];
        }

        return array_map(
            fn(array $row) => new HeatmapCell(
                month: $row['month'],
                frequencyBucket: $row['frequency_bucket'],
                customerCount: (int) $row['customer_count'],
                avgSpent: (float) $row['avg_spent'],
            ),
            $rows
        );
    }

    public function getAxisLabels(int $monthsBack = 12): array
    {
        $months = [];
        for ($i = $monthsBack - 1; $i >= 0; $i--) {
            $months[] = date('Y-m', strtotime("-{$i} months"));
        }

        return [
            'months' => $months,
            'frequency_buckets' => ['1 order', '2-3 orders', '4-6 orders', '7-10 orders', '10+ orders'],
        ];
    }
}
