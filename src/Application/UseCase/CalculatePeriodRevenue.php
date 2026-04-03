<?php

declare(strict_types=1);

namespace StatsMaster\Application\UseCase;

use StatsMaster\Domain\Repository\RevenueRepositoryInterface;
use StatsMaster\Domain\ValueObject\DateRange;
use StatsMaster\Infrastructure\Cache\CacheManager;

final class CalculatePeriodRevenue
{
    public function __construct(
        private RevenueRepositoryInterface $revenueRepo,
        private CacheManager $cache,
    ) {}

    public function execute(DateRange $dateRange): array
    {
        $cacheKey = 'revenue_' . $dateRange->getFromString() . '_' . $dateRange->getToString();
        $cached = $this->cache->get($cacheKey);
        if ($cached !== null) {
            return $cached;
        }

        $metrics = $this->revenueRepo->getRevenueMetrics($dateRange);
        $result = $metrics->toArray();

        $this->cache->set($cacheKey, $result, 3600);

        return $result;
    }
}
