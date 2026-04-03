<?php

declare(strict_types=1);

namespace StatsMaster\Controller\Api;

use PrestaShopBundle\Controller\Admin\PrestaShopAdminController;
use StatsMaster\Application\UseCase\CalculatePeriodRevenue;
use StatsMaster\Application\UseCase\ExportCustomersCsv;
use StatsMaster\Application\UseCase\FindBuyersByProduct;
use StatsMaster\Application\UseCase\GetCustomerList;
use StatsMaster\Application\UseCase\GetCustomerRetentionMap;
use StatsMaster\Application\UseCase\GetDashboardSummary;
use StatsMaster\Application\UseCase\GetModuleConfig;
use StatsMaster\Application\UseCase\SaveModuleConfig;
use StatsMaster\Domain\Repository\ProductBuyerRepositoryInterface;
use StatsMaster\Domain\ValueObject\DateRange;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

class ApiController extends PrestaShopAdminController
{
    public function __construct(
        private GetDashboardSummary $getDashboardSummary,
        private GetCustomerRetentionMap $getCustomerRetentionMap,
        private FindBuyersByProduct $findBuyersByProduct,
        private CalculatePeriodRevenue $calculatePeriodRevenue,
        private GetCustomerList $getCustomerList,
        private ExportCustomersCsv $exportCustomersCsv,
        private GetModuleConfig $getModuleConfig,
        private SaveModuleConfig $saveModuleConfig,
        private ProductBuyerRepositoryInterface $productBuyerRepo,
    ) {}

    // ─── Dashboard Summary ──────────────────────────────────────

    public function dashboardAction(Request $request): JsonResponse
    {
        try {
            $dateRange = $this->extractDateRange($request);
            $refresh = (bool) $request->query->get('refresh', false);
            $summary = $this->getDashboardSummary->execute($dateRange, $refresh);
            return new JsonResponse(['success' => true, 'data' => $summary->toArray()]);
        } catch (\Throwable $e) {
            return $this->errorResponse($e);
        }
    }

    // ─── Heatmap ────────────────────────────────────────────────

    public function heatmapAction(Request $request): JsonResponse
    {
        try {
            $months = max(1, (int) $request->query->get('months', 12));
            $data = $this->getCustomerRetentionMap->execute($months);
            return new JsonResponse(['success' => true, 'data' => $data]);
        } catch (\Throwable $e) {
            return $this->errorResponse($e);
        }
    }

    // ─── Product Buyers ─────────────────────────────────────────

    public function productBuyersAction(Request $request, int $productId): JsonResponse
    {
        try {
            $dateRange = $this->extractDateRange($request);
            $buyers = $this->findBuyersByProduct->execute($productId, $dateRange);
            return new JsonResponse(['success' => true, 'data' => $buyers]);
        } catch (\Throwable $e) {
            return $this->errorResponse($e);
        }
    }

    // ─── Revenue ────────────────────────────────────────────────

    public function revenueAction(Request $request): JsonResponse
    {
        try {
            $dateRange = $this->extractDateRange($request) ?? DateRange::lastDays(30);
            $data = $this->calculatePeriodRevenue->execute($dateRange);
            return new JsonResponse(['success' => true, 'data' => $data]);
        } catch (\Throwable $e) {
            return $this->errorResponse($e);
        }
    }

    // ─── Customer List ──────────────────────────────────────────

    public function customersAction(Request $request): JsonResponse
    {
        try {
            $page = max(1, (int) $request->query->get('page', 1));
            $perPage = min(100, max(1, (int) $request->query->get('per_page', 25)));
            $segment = $request->query->get('segment');
            $sortBy = $request->query->get('sort_by', 'total_spent');
            $sortDir = $request->query->get('sort_dir', 'DESC');
            $dateRange = $this->extractDateRange($request);

            $data = $this->getCustomerList->execute($page, $perPage, $segment, $sortBy, $sortDir, $dateRange);
            return new JsonResponse(['success' => true, 'data' => $data]);
        } catch (\Throwable $e) {
            return $this->errorResponse($e);
        }
    }

    // ─── CSV Export ─────────────────────────────────────────────

    public function exportCsvAction(Request $request): Response
    {
        try {
            $segment = $request->query->get('segment');
            $dateRange = $this->extractDateRange($request);

            $csv = $this->exportCustomersCsv->execute($segment, $dateRange);

            return new Response($csv, 200, [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="stats_master_customers_' . date('Y-m-d') . '.csv"',
            ]);
        } catch (\Throwable $e) {
            return $this->errorResponse($e);
        }
    }

    // ─── Product Autocomplete ───────────────────────────────────

    public function productsAction(Request $request): JsonResponse
    {
        try {
            $query = $request->query->get('q', '');
            $products = $this->productBuyerRepo->searchProducts($query);
            return new JsonResponse(['success' => true, 'data' => $products]);
        } catch (\Throwable $e) {
            return $this->errorResponse($e);
        }
    }

    // ─── Config ─────────────────────────────────────────────────

    public function getConfigAction(): JsonResponse
    {
        try {
            $config = $this->getModuleConfig->execute();
            // Decode JSON fields for the frontend
            foreach (['visible_kpis', 'csv_columns'] as $jsonKey) {
                if (isset($config[$jsonKey])) {
                    $decoded = json_decode($config[$jsonKey], true);
                    if (is_array($decoded)) {
                        $config[$jsonKey] = $decoded;
                    }
                }
            }
            return new JsonResponse(['success' => true, 'data' => $config]);
        } catch (\Throwable $e) {
            return $this->errorResponse($e);
        }
    }

    public function saveConfigAction(Request $request): JsonResponse
    {
        try {
            $body = json_decode($request->getContent(), true) ?? [];
            $this->saveModuleConfig->execute($body);
            return new JsonResponse(['success' => true, 'message' => 'Configuration saved']);
        } catch (\Throwable $e) {
            return $this->errorResponse($e);
        }
    }

    public function regenerateTokenAction(): JsonResponse
    {
        try {
            $newToken = bin2hex(random_bytes(16));
            $this->saveModuleConfig->execute(['api_token' => $newToken]);
            return new JsonResponse(['success' => true, 'data' => ['api_token' => $newToken], 'message' => 'Token regenerated']);
        } catch (\Throwable $e) {
            return $this->errorResponse($e);
        }
    }

    // ─── Helpers ────────────────────────────────────────────────

    private function extractDateRange(Request $request): ?DateRange
    {
        $from = $request->query->get('from');
        $to = $request->query->get('to');

        if ($from && $to) {
            return new DateRange($from, $to);
        }

        return null;
    }

    private function errorResponse(\Throwable $e): JsonResponse
    {
        return new JsonResponse([
            'success' => false,
            'error' => $e->getMessage(),
        ], 500);
    }
}
