<?php

declare(strict_types=1);

namespace StatsMaster\Application\UseCase;

use StatsMaster\Domain\Repository\ConfigRepositoryInterface;
use StatsMaster\Domain\Repository\CustomerKPIRepositoryInterface;
use StatsMaster\Domain\ValueObject\DateRange;
use StatsMaster\Domain\ValueObject\Thresholds;

final class ExportCustomersCsv
{
    public function __construct(
        private CustomerKPIRepositoryInterface $customerRepo,
        private ConfigRepositoryInterface $configRepo,
    ) {}

    /**
     * Generate CSV content string.
     */
    public function execute(?string $segment = null, ?DateRange $dateRange = null): string
    {
        $config = $this->configRepo->getAll();
        $thresholds = Thresholds::fromConfig($config);

        $columnsJson = $config['csv_columns'] ?? '["email","name","company","total_orders","total_spent","last_order_date"]';
        $columns = json_decode($columnsJson, true) ?: ['email', 'name', 'total_spent'];

        $customers = $this->customerRepo->findAll($dateRange, $segment, 'total_spent', 'DESC', 100000, 0);

        $columnMap = [
            'email' => 'Email',
            'name' => 'Name',
            'first_name' => 'First Name',
            'last_name' => 'Last Name',
            'company' => 'Company',
            'total_orders' => 'Total Orders',
            'total_spent' => 'Total Spent (€)',
            'avg_order_value' => 'Avg Order Value (€)',
            'ltv' => 'LTV (€)',
            'first_order_date' => 'First Order',
            'last_order_date' => 'Last Order',
            'days_since_last_order' => 'Days Since Last Order',
            'segment' => 'Segment',
        ];

        // Build header
        $header = array_map(fn($col) => $columnMap[$col] ?? ucfirst($col), $columns);

        $output = fopen('php://temp', 'r+');
        fputcsv($output, $header);

        foreach ($customers as $customer) {
            $customer->calculateSegment($thresholds->getWhaleLtv(), $thresholds->getZombieMonths());
            $row = $customer->toArray();

            // Map 'name' to full_name
            $row['name'] = $row['full_name'] ?? '';

            $csvRow = [];
            foreach ($columns as $col) {
                $csvRow[] = $row[$col] ?? '';
            }
            fputcsv($output, $csvRow);
        }

        rewind($output);
        $csv = stream_get_contents($output);
        fclose($output);

        return $csv;
    }
}
