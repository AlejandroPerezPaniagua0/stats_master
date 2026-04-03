<?php

declare(strict_types=1);

namespace StatsMaster\Domain\Repository;

use StatsMaster\Domain\Entity\RevenueMetrics;
use StatsMaster\Domain\ValueObject\DateRange;

interface RevenueRepositoryInterface
{
    public function getRevenueMetrics(DateRange $dateRange): RevenueMetrics;
}
