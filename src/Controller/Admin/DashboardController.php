<?php

declare(strict_types=1);

namespace StatsMaster\Controller\Admin;

use PrestaShopBundle\Controller\Admin\PrestaShopAdminController;
use StatsMaster\Application\UseCase\GetModuleConfig;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

class DashboardController extends PrestaShopAdminController
{
    public function __construct(
        private GetModuleConfig $getModuleConfig,
    ) {}

    public function indexAction(): Response
    {
        $config = $this->getModuleConfig->execute();

        // Generate the base API URL using the Symfony router
        $apiUrl = $this->generateUrl('stats_master_api_dashboard', [], UrlGeneratorInterface::ABSOLUTE_URL);
        $parsedUrl = parse_url($apiUrl);
        
        $port = isset($parsedUrl['port']) ? ':' . $parsedUrl['port'] : '';
        $apiBase = ($parsedUrl['scheme'] ?? 'http') . '://' . ($parsedUrl['host'] ?? 'localhost') . $port . preg_replace('#/dashboard$#', '', $parsedUrl['path'] ?? '');
        
        $apiToken = '';
        if (isset($parsedUrl['query'])) {
            parse_str($parsedUrl['query'], $queryArgs);
            $apiToken = $queryArgs['_token'] ?? '';
        }

        // Generate admin customer view URL (PS9 Symfony route: admin_customers_view)
        // Use a recognizable placeholder integer; the JS will replace it with the real customer ID
        $adminCustomerUrl = $this->generateUrl(
            'admin_customers_view',
            ['customerId' => 999999999],
            UrlGeneratorInterface::ABSOLUTE_URL
        );
        // Store the full URL with placeholder; JS will do str.replace('999999999', realId)
        // (no stripping needed — the route includes /view after the ID)

        $moduleDir = dirname(__DIR__, 3);
        $cssPath   = $moduleDir . '/views/css/stats_master.css';
        $jsPath    = $moduleDir . '/views/js/app.js';

        $css = file_exists($cssPath) ? file_get_contents($cssPath) : '';
        $js  = file_exists($jsPath)  ? file_get_contents($jsPath)  : '';

        return $this->render('@Modules/stats_master/views/templates/admin/dashboard.html.twig', [
            'css'              => $css,
            'js'               => $js,
            'apiBase'          => $apiBase,
            'apiToken'         => $apiToken,
            'adminCustomerUrl' => $adminCustomerUrl,
            'config'           => json_encode($config, JSON_HEX_QUOT | JSON_HEX_APOS),
            'layoutHeaderToolbarBtn' => [],
            'enableSidebar'          => true,
            'help_link'              => false,
        ]);
    }
}
