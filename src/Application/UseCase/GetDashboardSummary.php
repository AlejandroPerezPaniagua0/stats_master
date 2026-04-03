<?php

declare(strict_types=1);

namespace StatsMaster\Application\UseCase;

use StatsMaster\Application\DTO\DashboardSummaryDTO;
use StatsMaster\Domain\Entity\CustomerKPI;
use StatsMaster\Domain\Repository\ConfigRepositoryInterface;
use StatsMaster\Domain\Repository\CustomerKPIRepositoryInterface;
use StatsMaster\Domain\Repository\RevenueRepositoryInterface;
use StatsMaster\Domain\ValueObject\DateRange;
use StatsMaster\Domain\ValueObject\Thresholds;
use StatsMaster\Infrastructure\Cache\CacheManager;

final class GetDashboardSummary
{
    public function __construct(
        private CustomerKPIRepositoryInterface $customerRepo,
        private RevenueRepositoryInterface $revenueRepo,
        private ConfigRepositoryInterface $configRepo,
        private CacheManager $cache,
    ) {}

    public function execute(?DateRange $dateRange = null, bool $refresh = false): DashboardSummaryDTO
    {
        $cacheKey = 'dashboard_' . ($dateRange ? $dateRange->getFromString() . '_' . $dateRange->getToString() : 'all');
        $ttl = (int) $this->configRepo->get('cache_ttl', '21600');

        $cached = $refresh ? null : $this->cache->get($cacheKey);
        if ($cached !== null) {
            return $this->hydrate($cached);
        }

        $config = $this->configRepo->getAll();
        $thresholds = Thresholds::fromConfig($config);

        // Get all customer KPIs (no pagination for dashboard aggregation)
        $customers = $this->customerRepo->findAll($dateRange, null, 'total_spent', 'DESC', 10000, 0);
        $stats = $this->customerRepo->getAggregateStats($dateRange);

        // Apply segmentation
        $segments = ['whale' => 0, 'active' => 0, 'at_risk' => 0, 'zombie' => 0, 'new' => 0];
        $topWhales = [];

        foreach ($customers as $customer) {
            $customer->calculateSegment($thresholds->getWhaleLtv(), $thresholds->getZombieMonths());
            $seg = $customer->getSegment();
            $segments[$seg] = ($segments[$seg] ?? 0) + 1;

            if ($seg === CustomerKPI::SEGMENT_WHALE && count($topWhales) < 5) {
                $topWhales[] = $customer->toArray();
            }
        }

        $totalCustomers = count($customers);
        $activeCustomers = $segments['whale'] + $segments['active'];
        $churnRate = $totalCustomers > 0
            ? round(($segments['zombie'] / $totalCustomers) * 100, 2)
            : 0.0;

        $dto = new DashboardSummaryDTO(
            totalRevenue: (float) ($stats['total_revenue'] ?? 0),
            avgOrderValue: (float) ($stats['avg_order_value'] ?? 0),
            avgLtv: (float) ($stats['avg_ltv'] ?? 0),
            churnRate: $churnRate,
            activeCustomers: $activeCustomers,
            totalCustomers: $totalCustomers,
            whaleCount: $segments['whale'],
            atRiskCount: $segments['at_risk'],
            zombieCount: $segments['zombie'],
            totalOrders: (int) ($stats['total_orders'] ?? 0),
            topWhales: $topWhales,
            segmentDistribution: $segments,
        );

        $this->cache->set($cacheKey, $dto->toArray(), $ttl);

        return $dto;
    }

    private function hydrate(array $data): DashboardSummaryDTO
    {
        return new DashboardSummaryDTO(
            totalRevenue: (float) ($data['total_revenue'] ?? 0),
            avgOrderValue: (float) ($data['avg_order_value'] ?? 0),
            avgLtv: (float) ($data['avg_ltv'] ?? 0),
            churnRate: (float) ($data['churn_rate'] ?? 0),
            activeCustomers: (int) ($data['active_customers'] ?? 0),
            totalCustomers: (int) ($data['total_customers'] ?? 0),
            whaleCount: (int) ($data['whale_count'] ?? 0),
            atRiskCount: (int) ($data['at_risk_count'] ?? 0),
            zombieCount: (int) ($data['zombie_count'] ?? 0),
            totalOrders: (int) ($data['total_orders'] ?? 0),
            topWhales: $data['top_whales'] ?? [],
            segmentDistribution: $data['segment_distribution'] ?? [],
        );
    }
}
