<?php

declare(strict_types=1);

namespace StatsMaster\Domain\Repository;

use StatsMaster\Domain\Entity\HeatmapCell;

interface HeatmapRepositoryInterface
{
    /**
     * Build the retention heatmap grid.
     * @return HeatmapCell[]
     */
    public function getHeatmapData(int $monthsBack = 12): array;

    /**
     * Unique months and frequency buckets for axis labels.
     */
    public function getAxisLabels(int $monthsBack = 12): array;
}
