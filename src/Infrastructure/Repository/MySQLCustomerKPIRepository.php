<?php

declare(strict_types=1);

namespace StatsMaster\Infrastructure\Repository;

use StatsMaster\Domain\Entity\CustomerKPI;
use StatsMaster\Domain\Repository\CustomerKPIRepositoryInterface;
use StatsMaster\Domain\ValueObject\DateRange;

final class MySQLCustomerKPIRepository implements CustomerKPIRepositoryInterface
{
    private function db(): \Db
    {
        return \Db::getInstance(_PS_USE_SQL_SLAVE_);
    }

    /**
     * @return CustomerKPI[]
     */
    public function findAll(
        ?DateRange $dateRange = null,
        ?string $segment = null,
        string $sortBy = 'total_spent',
        string $sortDir = 'DESC',
        int $limit = 50,
        int $offset = 0,
    ): array {
        $sql = $this->buildCustomerQuery($dateRange);

        // Validate sort
        $allowedSort = ['total_spent', 'total_orders', 'avg_order_value', 'last_order_date', 'days_since_last_order', 'email'];
        if (!in_array($sortBy, $allowedSort, true)) {
            $sortBy = 'total_spent';
        }
        $sortDir = strtoupper($sortDir) === 'ASC' ? 'ASC' : 'DESC';

        $sql .= " ORDER BY `{$sortBy}` {$sortDir}";
        $sql .= ' LIMIT ' . (int) $limit . ' OFFSET ' . (int) $offset;

        $rows = $this->db()->executeS($sql);
        if (!is_array($rows)) {
            return [];
        }

        return array_map(fn(array $row) => $this->hydrate($row), $rows);
    }

    public function countAll(?DateRange $dateRange = null, ?string $segment = null): int
    {
        $innerSql = $this->buildCustomerQuery($dateRange);
        $sql = "SELECT COUNT(*) FROM ({$innerSql}) AS sub";

        return (int) $this->db()->getValue($sql);
    }

    public function getAggregateStats(?DateRange $dateRange = null): array
    {
        $prefix = _DB_PREFIX_;
        $where = '1=1';
        if ($dateRange) {
            $where .= " AND o.date_add BETWEEN '" . pSQL($dateRange->getFromString()) . " 00:00:00' AND '" . pSQL($dateRange->getToString()) . " 23:59:59'";
        }

        // Global stats
        $sql = "
            SELECT
                COALESCE(SUM(o.total_paid_tax_incl), 0) AS total_revenue,
                COALESCE(AVG(o.total_paid_tax_incl), 0) AS avg_order_value,
                COUNT(DISTINCT o.id_order)                AS total_orders,
                COUNT(DISTINCT o.id_customer)              AS total_customers
            FROM `{$prefix}orders` o
            INNER JOIN `{$prefix}order_state` os ON os.id_order_state = o.current_state
            WHERE (o.valid = 1 OR os.paid = 1)
                AND {$where}
        ";

        $stats = $this->db()->getRow($sql);

        // Average LTV
        $ltvSql = "
            SELECT COALESCE(AVG(customer_total), 0) AS avg_ltv
            FROM (
                SELECT SUM(o.total_paid_tax_incl) AS customer_total
                FROM `{$prefix}orders` o
                INNER JOIN `{$prefix}order_state` os ON os.id_order_state = o.current_state
                WHERE (o.valid = 1 OR os.paid = 1) AND {$where}
                GROUP BY o.id_customer
            ) AS ltv_sub
        ";

        $ltvRow = $this->db()->getRow($ltvSql);

        return [
            'total_revenue' => (float) ($stats['total_revenue'] ?? 0),
            'avg_order_value' => (float) ($stats['avg_order_value'] ?? 0),
            'total_orders' => (int) ($stats['total_orders'] ?? 0),
            'total_customers' => (int) ($stats['total_customers'] ?? 0),
            'avg_ltv' => (float) ($ltvRow['avg_ltv'] ?? 0),
        ];
    }

    // ─── Private helpers ────────────────────────────────────────

    private function buildCustomerQuery(?DateRange $dateRange = null): string
    {
        $prefix = _DB_PREFIX_;
        $dateWhere = '';
        if ($dateRange) {
            $dateWhere = "AND o.date_add BETWEEN '" . pSQL($dateRange->getFromString()) . " 00:00:00' AND '" . pSQL($dateRange->getToString()) . " 23:59:59'";
        }

        return "
            SELECT
                c.id_customer                                          AS customer_id,
                c.email,
                c.firstname                                            AS first_name,
                c.lastname                                             AS last_name,
                COALESCE(c.company, '')                                AS company,
                COUNT(DISTINCT o.id_order)                             AS total_orders,
                COALESCE(SUM(o.total_paid_tax_incl), 0)                AS total_spent,
                COALESCE(AVG(o.total_paid_tax_incl), 0)                AS avg_order_value,
                MIN(o.date_add)                                        AS first_order_date,
                MAX(o.date_add)                                        AS last_order_date,
                DATEDIFF(NOW(), MAX(o.date_add))                       AS days_since_last_order
            FROM `{$prefix}customer` c
            INNER JOIN `{$prefix}orders` o ON o.id_customer = c.id_customer
            INNER JOIN `{$prefix}order_state` os ON os.id_order_state = o.current_state
            WHERE (o.valid = 1 OR os.paid = 1)
                AND c.deleted = 0
                {$dateWhere}
            GROUP BY c.id_customer
        ";
    }

    private function hydrate(array $row): CustomerKPI
    {
        return new CustomerKPI(
            customerId: (int) $row['customer_id'],
            email: (string) $row['email'],
            firstName: (string) $row['first_name'],
            lastName: (string) $row['last_name'],
            company: (string) $row['company'],
            totalOrders: (int) $row['total_orders'],
            totalSpent: (float) $row['total_spent'],
            avgOrderValue: (float) $row['avg_order_value'],
            firstOrderDate: (string) ($row['first_order_date'] ?? ''),
            lastOrderDate: (string) ($row['last_order_date'] ?? ''),
            daysSinceLastOrder: (int) ($row['days_since_last_order'] ?? 0),
        );
    }
}
