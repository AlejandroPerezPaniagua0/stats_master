<?php

declare(strict_types=1);

namespace StatsMaster\Infrastructure\Repository;

use StatsMaster\Domain\Entity\ProductBuyer;
use StatsMaster\Domain\Repository\ProductBuyerRepositoryInterface;
use StatsMaster\Domain\ValueObject\DateRange;

final class MySQLProductBuyerRepository implements ProductBuyerRepositoryInterface
{
    private function db(): \Db
    {
        return \Db::getInstance(_PS_USE_SQL_SLAVE_);
    }

    /**
     * @return ProductBuyer[]
     */
    public function findByProduct(int $productId, ?DateRange $dateRange = null): array
    {
        $prefix = _DB_PREFIX_;
        $dateWhere = '';
        if ($dateRange) {
            $dateWhere = "AND o.date_add BETWEEN '" . pSQL($dateRange->getFromString()) . " 00:00:00' AND '" . pSQL($dateRange->getToString()) . " 23:59:59'";
        }

        $sql = "
            SELECT
                c.id_customer              AS customer_id,
                c.email,
                c.firstname                AS first_name,
                c.lastname                 AS last_name,
                od.product_name,
                SUM(od.product_quantity)    AS quantity_bought,
                SUM(od.total_price_tax_incl) AS total_spent_on_product,
                MAX(o.date_add)            AS last_purchase_date,
                COALESCE(ltv.total_ltv, 0) AS customer_ltv
            FROM `{$prefix}order_detail` od
            INNER JOIN `{$prefix}orders` o ON o.id_order = od.id_order
            INNER JOIN `{$prefix}order_state` os ON os.id_order_state = o.current_state
            INNER JOIN `{$prefix}customer` c ON c.id_customer = o.id_customer
            LEFT JOIN (
                SELECT lv.id_customer, SUM(lv.total_paid_tax_incl) AS total_ltv
                FROM `{$prefix}orders` lv
                INNER JOIN `{$prefix}order_state` los ON los.id_order_state = lv.current_state
                WHERE (lv.valid = 1 OR los.paid = 1)
                GROUP BY lv.id_customer
            ) ltv ON ltv.id_customer = c.id_customer
            WHERE od.product_id = " . (int) $productId . "
                AND (o.valid = 1 OR os.paid = 1)
                AND c.deleted = 0
                {$dateWhere}
            GROUP BY c.id_customer, od.product_name
            ORDER BY total_spent_on_product DESC
        ";

        $rows = $this->db()->executeS($sql);
        if (!is_array($rows)) {
            return [];
        }

        return array_map(
            fn(array $row) => new ProductBuyer(
                customerId: (int) $row['customer_id'],
                email: (string) $row['email'],
                firstName: (string) $row['first_name'],
                lastName: (string) $row['last_name'],
                productName: (string) $row['product_name'],
                quantityBought: (int) $row['quantity_bought'],
                totalSpentOnProduct: (float) $row['total_spent_on_product'],
                lastPurchaseDate: (string) $row['last_purchase_date'],
                customerLtv: (float) $row['customer_ltv'],
            ),
            $rows
        );
    }

    /**
     * Product autocomplete for search.
     */
    public function searchProducts(string $query, int $limit = 20): array
    {
        $prefix = _DB_PREFIX_;
        $q = pSQL($query);

        $sql = "
            SELECT p.id_product AS id, pl.name
            FROM `{$prefix}product` p
            INNER JOIN `{$prefix}product_lang` pl ON pl.id_product = p.id_product AND pl.id_lang = 1
            WHERE pl.name LIKE '%{$q}%'
               OR p.id_product = " . (int) $query . "
            ORDER BY pl.name ASC
            LIMIT " . (int) $limit;

        $rows = $this->db()->executeS($sql);

        return is_array($rows) ? $rows : [];
    }
}
