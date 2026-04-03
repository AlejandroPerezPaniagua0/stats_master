<?php

declare(strict_types=1);

namespace StatsMaster\Domain\Repository;

use StatsMaster\Domain\Entity\ProductBuyer;
use StatsMaster\Domain\ValueObject\DateRange;

interface ProductBuyerRepositoryInterface
{
    /**
     * @return ProductBuyer[]
     */
    public function findByProduct(int $productId, ?DateRange $dateRange = null): array;

    /**
     * Product autocomplete search.
     * @return array<array{id: int, name: string}>
     */
    public function searchProducts(string $query, int $limit = 20): array;
}
