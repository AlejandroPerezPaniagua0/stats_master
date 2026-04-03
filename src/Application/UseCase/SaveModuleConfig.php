<?php

declare(strict_types=1);

namespace StatsMaster\Application\UseCase;

use StatsMaster\Domain\Repository\ConfigRepositoryInterface;

final class SaveModuleConfig
{
    public function __construct(
        private ConfigRepositoryInterface $configRepository,
    ) {}

    /**
     * Persist configuration key-value pairs.
     */
    public function execute(array $config): void
    {
        $allowedKeys = [
            'whale_ltv_threshold',
            'zombie_months',
            'heatmap_cold_max',
            'heatmap_warm_max',
            'visible_kpis',
            'cache_ttl',
            'csv_columns',
            'show_heatmap',
            'show_product_trace',
        ];

        $filtered = array_intersect_key($config, array_flip($allowedKeys));

        // Encode arrays to JSON
        foreach (['visible_kpis', 'csv_columns'] as $jsonKey) {
            if (isset($filtered[$jsonKey]) && is_array($filtered[$jsonKey])) {
                $filtered[$jsonKey] = json_encode($filtered[$jsonKey]);
            }
        }

        $this->configRepository->setMany($filtered);
    }
}
