<?php

declare(strict_types=1);

namespace StatsMaster\Domain\Repository;

use StatsMaster\Domain\Entity\CustomerKPI;
use StatsMaster\Domain\ValueObject\DateRange;

interface CustomerKPIRepositoryInterface
{
    /**
     * @return CustomerKPI[]
     */
    public function findAll(?DateRange $dateRange = null, ?string $segment = null, string $sortBy = 'total_spent', string $sortDir = 'DESC', int $limit = 50, int $offset = 0): array;

    public function countAll(?DateRange $dateRange = null, ?string $segment = null): int;

    /**
     * Get aggregate stats for dashboard: total customers, whales count, at-risk count, avg LTV, churn rate.
     */
    public function getAggregateStats(?DateRange $dateRange = null): array;
}
