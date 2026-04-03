<?php

declare(strict_types=1);

namespace StatsMaster\Domain\Entity;

/**
 * Represents a customer's aggregated KPIs across all orders.
 */
final class CustomerKPI
{
    public const SEGMENT_WHALE = 'whale';
    public const SEGMENT_ACTIVE = 'active';
    public const SEGMENT_AT_RISK = 'at_risk';
    public const SEGMENT_ZOMBIE = 'zombie';
    public const SEGMENT_NEW = 'new';

    private string $segment;

    public function __construct(
        private int $customerId,
        private string $email,
        private string $firstName,
        private string $lastName,
        private string $company,
        private int $totalOrders,
        private float $totalSpent,
        private float $avgOrderValue,
        private string $firstOrderDate,
        private string $lastOrderDate,
        private int $daysSinceLastOrder,
    ) {
        $this->segment = self::SEGMENT_NEW;
    }

    // ─── Segment Calculation (Core Business Logic) ───────────────

    /**
     * Determine customer segment based on configurable thresholds.
     */
    public function calculateSegment(float $whaleLtv, int $zombieMonths): self
    {
        $zombieDays = $zombieMonths * 30;

        if ($this->totalSpent >= $whaleLtv) {
            $this->segment = self::SEGMENT_WHALE;
        } elseif ($this->daysSinceLastOrder > $zombieDays) {
            $this->segment = self::SEGMENT_ZOMBIE;
        } elseif ($this->daysSinceLastOrder > ($zombieDays / 2)) {
            $this->segment = self::SEGMENT_AT_RISK;
        } elseif ($this->totalOrders >= 2) {
            $this->segment = self::SEGMENT_ACTIVE;
        } else {
            $this->segment = self::SEGMENT_NEW;
        }

        return $this;
    }

    public function getLtv(): float
    {
        return $this->totalSpent;
    }

    // ─── Getters ─────────────────────────────────────────────────

    public function getCustomerId(): int { return $this->customerId; }
    public function getEmail(): string { return $this->email; }
    public function getFirstName(): string { return $this->firstName; }
    public function getLastName(): string { return $this->lastName; }
    public function getFullName(): string { return trim($this->firstName . ' ' . $this->lastName); }
    public function getCompany(): string { return $this->company; }
    public function getTotalOrders(): int { return $this->totalOrders; }
    public function getTotalSpent(): float { return $this->totalSpent; }
    public function getAvgOrderValue(): float { return $this->avgOrderValue; }
    public function getFirstOrderDate(): string { return $this->firstOrderDate; }
    public function getLastOrderDate(): string { return $this->lastOrderDate; }
    public function getDaysSinceLastOrder(): int { return $this->daysSinceLastOrder; }
    public function getSegment(): string { return $this->segment; }

    // ─── Serialisation ───────────────────────────────────────────

    public function toArray(): array
    {
        return [
            'customer_id' => $this->customerId,
            'email' => $this->email,
            'first_name' => $this->firstName,
            'last_name' => $this->lastName,
            'full_name' => $this->getFullName(),
            'company' => $this->company,
            'total_orders' => $this->totalOrders,
            'total_spent' => round($this->totalSpent, 2),
            'avg_order_value' => round($this->avgOrderValue, 2),
            'ltv' => round($this->getLtv(), 2),
            'first_order_date' => $this->firstOrderDate,
            'last_order_date' => $this->lastOrderDate,
            'days_since_last_order' => $this->daysSinceLastOrder,
            'segment' => $this->segment,
        ];
    }
}
