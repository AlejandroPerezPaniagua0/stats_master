<?php

declare(strict_types=1);

namespace StatsMaster\Application\DTO;

final class DashboardSummaryDTO
{
    public function __construct(
        public float $totalRevenue,
        public float $avgOrderValue,
        public float $avgLtv,
        public float $churnRate,
        public int $activeCustomers,
        public int $totalCustomers,
        public int $whaleCount,
        public int $atRiskCount,
        public int $zombieCount,
        public int $totalOrders,
        public array $topWhales,
        public array $segmentDistribution,
        )
    {
    }

    public function toArray(): array
    {
        return [
            'total_revenue' => round($this->totalRevenue, 2),
            'avg_order_value' => round($this->avgOrderValue, 2),
            'avg_ltv' => round($this->avgLtv, 2),
            'churn_rate' => round($this->churnRate, 2),
            'active_customers' => $this->activeCustomers,
            'total_customers' => $this->totalCustomers,
            'whale_count' => $this->whaleCount,
            'at_risk_count' => $this->atRiskCount,
            'zombie_count' => $this->zombieCount,
            'total_orders' => $this->totalOrders,
            'top_whales' => $this->topWhales,
            'segment_distribution' => $this->segmentDistribution,
        ];
    }

    public function fromArray(array $data): self
    {
        return new self(
            $data['total_revenue'],
            $data['avg_order_value'],
            $data['avg_ltv'],
            $data['churn_rate'],
            $data['active_customers'],
            $data['total_customers'],
            $data['whale_count'],
            $data['at_risk_count'],
            $data['zombie_count'],
            $data['total_orders'],
            $data['top_whales'],
            $data['segment_distribution'],
        );
    }
}