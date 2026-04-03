<?php

declare(strict_types=1);

namespace StatsMaster\Application\UseCase;

use StatsMaster\Domain\Repository\ProductBuyerRepositoryInterface;
use StatsMaster\Domain\ValueObject\DateRange;

final class FindBuyersByProduct
{
    public function __construct(
        private ProductBuyerRepositoryInterface $productBuyerRepo,
    ) {}

    /**
     * @return array<array>
     */
    public function execute(int $productId, ?DateRange $dateRange = null): array
    {
        $buyers = $this->productBuyerRepo->findByProduct($productId, $dateRange);

        return array_map(fn($buyer) => $buyer->toArray(), $buyers);
    }
}
