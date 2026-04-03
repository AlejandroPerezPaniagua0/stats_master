<?php
/**
 * Stats Master - Customer-Centric Revenue Intelligence
 */

declare(strict_types=1);

class Stats_MasterExternalModuleFrontController extends ModuleFrontController
{
    /** @var bool */
    public $ajax = true;

    public function init(): void
    {
        parent::init();

        // Enforce JSON response
        header('Content-Type: application/json');

        try {
            $this->validateToken();
            $this->processApiRequest();
        } catch (\Throwable $e) {
            $this->outputError($e->getMessage(), $e->getCode() ?: 500);
        }
        
        exit;
    }

    private function validateToken(): void
    {
        // Obtener el token real de la BBDD (la tabla config se lee a través del repositorio/use case)
        $container = \PrestaShop\PrestaShop\Adapter\SymfonyContainer::getInstance();
        if (!$container) {
            throw new \Exception('Service container not available', 500);
        }

        $getConfig = $container->get('stats_master.usecase.get_module_config');
        $config = $getConfig->execute();

        $validToken = $config['api_token'] ?? null;

        if (!$validToken) {
            throw new \Exception('API Integration not configured. Token missing.', 403);
        }

        // Leer el token mandado por el cliente
        $authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
        $apiKeyHeader = $_SERVER['HTTP_X_API_KEY'] ?? '';

        $receivedToken = null;
        if (str_starts_with($authHeader, 'Bearer ')) {
            $receivedToken = substr($authHeader, 7);
        } elseif (!empty($apiKeyHeader)) {
            $receivedToken = $apiKeyHeader;
        }

        if ($receivedToken !== $validToken) {
            throw new \Exception('Unauthorized: Invalid API Token.', 401);
        }
    }

    private function processApiRequest(): void
    {
        $action = Tools::getValue('action');
        $container = \PrestaShop\PrestaShop\Adapter\SymfonyContainer::getInstance();

        switch ($action) {
            case 'revenue':
                $useCase = $container->get('stats_master.usecase.calculate_period_revenue');
                $dateRange = null; // Para simplificar asume 30 dias por defecto o usar lógica
                // ... lógica de fechas
                $from = Tools::getValue('from');
                $to = Tools::getValue('to');
                if ($from && $to) {
                    $dateRange = new \StatsMaster\Domain\ValueObject\DateRange($from, $to);
                } else {
                    $dateRange = \StatsMaster\Domain\ValueObject\DateRange::lastDays(30);
                }
                
                $data = $useCase->execute($dateRange);
                $this->outputSuccess($data);
                break;

            case 'dashboard':
                $useCase = $container->get('stats_master.usecase.get_dashboard_summary');
                
                $from = Tools::getValue('from');
                $to = Tools::getValue('to');
                $dateRange = null;
                if ($from && $to) {
                    $dateRange = new \StatsMaster\Domain\ValueObject\DateRange($from, $to);
                }

                $data = $useCase->execute($dateRange, false);
                $this->outputSuccess($data->toArray());
                break;

            default:
                throw new \Exception('Action not found', 404);
        }
    }

    private function outputSuccess(array|object $data): void
    {
        echo json_encode(['success' => true, 'data' => $data], JSON_THROW_ON_ERROR);
        exit;
    }

    private function outputError(string $message, int $code): void
    {
        http_response_code($code >= 400 && $code < 600 ? $code : 500);
        echo json_encode(['success' => false, 'error' => $message]);
        exit;
    }
}
