<?php
/**
 * Stats Master - Customer-Centric Revenue Intelligence
 *
 * @author    Stats Master
 * @copyright 2024 Stats Master
 * @license   AFL-3.0
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

require_once __DIR__ . '/vendor/autoload.php';

class Stats_Master extends Module
{
    public function __construct()
    {
        $this->name = 'stats_master';
        $this->tab = 'analytics_stats';
        $this->version = '1.0.0';
        $this->author = 'Alejandro Pérez Paniagua';
        $this->need_instance = 0;
        $this->ps_versions_compliancy = ['min' => '9.0.0', 'max' => _PS_VERSION_];
        $this->bootstrap = true;

        parent::__construct();

        $this->displayName = $this->trans('Stats Master — Revenue Intelligence', [], 'Modules.Statsmaster.Admin');
        $this->description = $this->trans(
            'Customer-centric analytics: retention heatmaps, product-buyer tracing, revenue metrics & CRM exports.',
            [],
            'Modules.Statsmaster.Admin'
        );
        $this->confirmUninstall = $this->trans('Are you sure you want to uninstall Stats Master? All configuration will be removed.', [], 'Modules.Statsmaster.Admin');
    }

    /**
     * Install the module: create config table, register tab, set defaults.
     */
    public function install(): bool
    {
        return parent::install()
            && $this->installDatabase()
            && $this->installTab()
            && $this->setDefaultConfig();
    }

    /**
     * Uninstall: drop config table, remove tab.
     */
    public function uninstall(): bool
    {
        return $this->uninstallDatabase()
            && $this->uninstallTab()
            && parent::uninstall();
    }

    /**
     * Module is using Symfony routing — tell PrestaShop where to find routes.
     */
    public function isUsingNewTranslationSystem(): bool
    {
        return true;
    }

    // ─── Database ────────────────────────────────────────────────────

    private function installDatabase(): bool
    {
        return $this->executeSqlFile('install.sql');
    }

    private function uninstallDatabase(): bool
    {
        return $this->executeSqlFile('uninstall.sql');
    }

    /**
     * Execute a SQL file from the sql/ directory, replacing placeholders.
     * Supports multiple statements separated by semicolons.
     */
    private function executeSqlFile(string $filename): bool
    {
        $path = __DIR__ . '/sql/' . $filename;

        if (!file_exists($path)) {
            return false;
        }

        $sql = file_get_contents($path);
        $sql = str_replace('PREFIX_', _DB_PREFIX_, $sql);
        $sql = str_replace('ENGINE_TYPE', _MYSQL_ENGINE_, $sql);

        // Support multiple statements
        $statements = array_filter(
            array_map('trim', explode(';', $sql)),
            fn(string $s) => !empty($s)
        );

        $db = Db::getInstance();
        foreach ($statements as $statement) {
            if (!$db->execute($statement)) {
                return false;
            }
        }

        return true;
    }

    // ─── Admin Tab ───────────────────────────────────────────────────

    private function installTab(): bool
    {
        $tab = new Tab();
        $tab->active = 1;
        $tab->class_name = 'StatsMasterDashboard';
        $tab->route_name = 'stats_master_dashboard';
        $tab->name = [];

        foreach (Language::getLanguages(true) as $lang) {
            $tab->name[$lang['id_lang']] = 'Stats Master';
        }

        $tab->id_parent = (int) Tab::getIdFromClassName('AdminStats');
        if (!$tab->id_parent) {
            $tab->id_parent = (int) Tab::getIdFromClassName('AdminParentCustomer');
        }
        $tab->module = $this->name;

        return $tab->add();
    }

    private function uninstallTab(): bool
    {
        $id = (int) Tab::getIdFromClassName('StatsMasterDashboard');
        if (!$id) {
            return true;
        }

        $tab = new Tab($id);
        return $tab->delete();
    }

    // ─── Default Configuration ───────────────────────────────────────

    private function setDefaultConfig(): bool
    {
        $defaults = [
            'whale_ltv_threshold' => '1000',
            'zombie_months' => '6',
            'heatmap_cold_max' => '50',
            'heatmap_warm_max' => '500',
            'visible_kpis' => json_encode(['revenue', 'aov', 'churn_rate', 'ltv', 'active_customers']),
            'cache_ttl' => '300', // 5 minutes
            'csv_columns' => json_encode(['email', 'name', 'company', 'total_orders', 'total_spent', 'last_order_date']),
            'show_heatmap' => '1',
            'show_product_trace' => '1',
            'api_token' => bin2hex(random_bytes(16)),
        ];

        $db = Db::getInstance();
        foreach ($defaults as $key => $value) {
            $db->insert('stats_master_config', [
                'config_key' => pSQL($key),
                'config_value' => pSQL($value),
            ], false, true, Db::ON_DUPLICATE_KEY);
        }

        return true;
    }
}
