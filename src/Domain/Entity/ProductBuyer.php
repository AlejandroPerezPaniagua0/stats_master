<?php

declare(strict_types=1);

namespace StatsMaster\Domain\Entity;

/**
 * A customer who has purchased a given product.
 */
final class ProductBuyer
{
    public function __construct(
        private int $customerId,
        private string $email,
        private string $firstName,
        private string $lastName,
        private string $productName,
        private int $quantityBought,
        private float $totalSpentOnProduct,
        private string $lastPurchaseDate,
        private float $customerLtv,
    ) {}

    // ─── Getters ─────────────────────────────────────────────────

    public function getCustomerId(): int { return $this->customerId; }
    public function getEmail(): string { return $this->email; }
    public function getFullName(): string { return trim($this->firstName . ' ' . $this->lastName); }
    public function getProductName(): string { return $this->productName; }
    public function getQuantityBought(): int { return $this->quantityBought; }
    public function getTotalSpentOnProduct(): float { return $this->totalSpentOnProduct; }
    public function getLastPurchaseDate(): string { return $this->lastPurchaseDate; }
    public function getCustomerLtv(): float { return $this->customerLtv; }

    public function toArray(): array
    {
        return [
            'customer_id' => $this->customerId,
            'email' => $this->email,
            'full_name' => $this->getFullName(),
            'product_name' => $this->productName,
            'quantity_bought' => $this->quantityBought,
            'total_spent_on_product' => round($this->totalSpentOnProduct, 2),
            'last_purchase_date' => $this->lastPurchaseDate,
            'customer_ltv' => round($this->customerLtv, 2),
        ];
    }
}
