<?php

declare(strict_types=1);

namespace StatsMaster\Domain\Entity;

/**
 * One cell in the retention heatmap.
 * X-axis = month of last purchase, Y-axis = order frequency bucket.
 */
final class HeatmapCell
{
    public const INTENSITY_COLD = 'cold';
    public const INTENSITY_WARM = 'warm';
    public const INTENSITY_HOT = 'hot';

    private string $intensity;

    public function __construct(
        private string $month,
        private string $frequencyBucket,
        private int $customerCount,
        private float $avgSpent,
    ) {
        $this->intensity = self::INTENSITY_COLD;
    }

    /**
     * Apply colour thresholds to determine intensity.
     */
    public function applyThresholds(float $coldMax, float $warmMax): self
    {
        if ($this->avgSpent > $warmMax) {
            $this->intensity = self::INTENSITY_HOT;
        } elseif ($this->avgSpent > $coldMax) {
            $this->intensity = self::INTENSITY_WARM;
        } else {
            $this->intensity = self::INTENSITY_COLD;
        }

        return $this;
    }

    // ─── Getters ─────────────────────────────────────────────────

    public function getMonth(): string { return $this->month; }
    public function getFrequencyBucket(): string { return $this->frequencyBucket; }
    public function getCustomerCount(): int { return $this->customerCount; }
    public function getAvgSpent(): float { return $this->avgSpent; }
    public function getIntensity(): string { return $this->intensity; }

    public function toArray(): array
    {
        return [
            'month' => $this->month,
            'frequency_bucket' => $this->frequencyBucket,
            'customer_count' => $this->customerCount,
            'avg_spent' => round($this->avgSpent, 2),
            'intensity' => $this->intensity,
        ];
    }
}
