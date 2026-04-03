<?php

declare(strict_types=1);

namespace StatsMaster\Domain\Entity;

/**
 * Aggregated revenue metrics for a given time period.
 */
final class RevenueMetrics
{
    public function __construct(
        private float $totalRevenue,
        private float $averageOrderValue,
        private int $totalOrders,
        private int $totalCustomers,
        private int $newCustomers,
        private int $returningCustomers,
        private array $revenueByDay,
    ) {}

    public function getConversionRate(): float
    {
        if ($this->totalCustomers === 0) {
            return 0.0;
        }
        return round(($this->returningCustomers / $this->totalCustomers) * 100, 2);
    }

    // ─── Getters ─────────────────────────────────────────────────

    public function getTotalRevenue(): float { return $this->totalRevenue; }
    public function getAverageOrderValue(): float { return $this->averageOrderValue; }
    public function getTotalOrders(): int { return $this->totalOrders; }
    public function getTotalCustomers(): int { return $this->totalCustomers; }
    public function getNewCustomers(): int { return $this->newCustomers; }
    public function getReturningCustomers(): int { return $this->returningCustomers; }
    public function getRevenueByDay(): array { return $this->revenueByDay; }

    public function toArray(): array
    {
        return [
            'total_revenue' => round($this->totalRevenue, 2),
            'average_order_value' => round($this->averageOrderValue, 2),
            'total_orders' => $this->totalOrders,
            'total_customers' => $this->totalCustomers,
            'new_customers' => $this->newCustomers,
            'returning_customers' => $this->returningCustomers,
            'conversion_rate' => $this->getConversionRate(),
            'revenue_by_day' => $this->revenueByDay,
        ];
    }
}
