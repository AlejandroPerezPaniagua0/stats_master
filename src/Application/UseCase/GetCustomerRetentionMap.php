<?php

declare(strict_types=1);

namespace StatsMaster\Application\UseCase;

use StatsMaster\Domain\Entity\HeatmapCell;
use StatsMaster\Domain\Repository\ConfigRepositoryInterface;
use StatsMaster\Domain\Repository\HeatmapRepositoryInterface;
use StatsMaster\Domain\ValueObject\Thresholds;
use StatsMaster\Infrastructure\Cache\CacheManager;

final class GetCustomerRetentionMap
{
    public function __construct(
        private HeatmapRepositoryInterface $heatmapRepo,
        private ConfigRepositoryInterface $configRepo,
        private CacheManager $cache,
    ) {}

    /**
     * @return array{cells: array, months: string[], frequency_buckets: string[]}
     */
    public function execute(int $monthsBack = 12): array
    {
        $cacheKey = "heatmap_{$monthsBack}";
        $ttl = (int) $this->configRepo->get('cache_ttl', '21600');

        $cached = $this->cache->get($cacheKey);
        if ($cached !== null) {
            return $cached;
        }

        $config = $this->configRepo->getAll();
        $thresholds = Thresholds::fromConfig($config);

        $cells = $this->heatmapRepo->getHeatmapData($monthsBack);
        $axisLabels = $this->heatmapRepo->getAxisLabels($monthsBack);

        // Apply thresholds for intensity colouring
        $cellsData = array_map(
            fn(HeatmapCell $cell) => $cell
                ->applyThresholds($thresholds->getHeatmapColdMax(), $thresholds->getHeatmapWarmMax())
                ->toArray(),
            $cells
        );

        $result = [
            'cells' => $cellsData,
            'months' => $axisLabels['months'] ?? [],
            'frequency_buckets' => $axisLabels['frequency_buckets'] ?? [],
        ];

        $this->cache->set($cacheKey, $result, $ttl);

        return $result;
    }
}
