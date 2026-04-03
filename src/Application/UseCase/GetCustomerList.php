<?php

declare(strict_types=1);

namespace StatsMaster\Application\UseCase;

use StatsMaster\Domain\Repository\ConfigRepositoryInterface;
use StatsMaster\Domain\Repository\CustomerKPIRepositoryInterface;
use StatsMaster\Domain\ValueObject\DateRange;
use StatsMaster\Domain\ValueObject\Thresholds;

final class GetCustomerList
{
    public function __construct(
        private CustomerKPIRepositoryInterface $customerRepo,
        private ConfigRepositoryInterface $configRepo,
    ) {}

    /**
     * @return array{customers: array[], total: int, page: int, per_page: int}
     */
    public function execute(
        int $page = 1,
        int $perPage = 25,
        ?string $segment = null,
        string $sortBy = 'total_spent',
        string $sortDir = 'DESC',
        ?DateRange $dateRange = null,
    ): array {
        $offset = ($page - 1) * $perPage;
        $total = $this->customerRepo->countAll($dateRange, $segment);
        $customers = $this->customerRepo->findAll($dateRange, $segment, $sortBy, $sortDir, $perPage, $offset);

        $config = $this->configRepo->getAll();
        $thresholds = Thresholds::fromConfig($config);

        $data = [];
        foreach ($customers as $customer) {
            $customer->calculateSegment($thresholds->getWhaleLtv(), $thresholds->getZombieMonths());
            $data[] = $customer->toArray();
        }

        return [
            'customers' => $data,
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
        ];
    }
}
