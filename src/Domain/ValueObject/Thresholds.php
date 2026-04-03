<?php

declare(strict_types=1);

namespace StatsMaster\Domain\ValueObject;

/**
 * Immutable segmentation thresholds.
 */
final class Thresholds
{
    public function __construct(
        private float $whaleLtv,
        private int $zombieMonths,
        private float $heatmapColdMax,
        private float $heatmapWarmMax,
    ) {}

    public static function fromConfig(array $config): self
    {
        return new self(
            (float) ($config['whale_ltv_threshold'] ?? 1000),
            (int) ($config['zombie_months'] ?? 6),
            (float) ($config['heatmap_cold_max'] ?? 50),
            (float) ($config['heatmap_warm_max'] ?? 500),
        );
    }

    public function getWhaleLtv(): float { return $this->whaleLtv; }
    public function getZombieMonths(): int { return $this->zombieMonths; }
    public function getHeatmapColdMax(): float { return $this->heatmapColdMax; }
    public function getHeatmapWarmMax(): float { return $this->heatmapWarmMax; }
}
