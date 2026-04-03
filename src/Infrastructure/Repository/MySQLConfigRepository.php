<?php

declare(strict_types=1);

namespace StatsMaster\Infrastructure\Repository;

use StatsMaster\Domain\Repository\ConfigRepositoryInterface;

final class MySQLConfigRepository implements ConfigRepositoryInterface
{
    private function db(): \Db
    {
        return \Db::getInstance();
    }

    private function table(): string
    {
        return _DB_PREFIX_ . 'stats_master_config';
    }

    public function get(string $key, ?string $default = null): ?string
    {
        $sql = 'SELECT `config_value` FROM `' . $this->table() . '` WHERE `config_key` = \'' . pSQL($key) . '\'';
        $result = $this->db()->getValue($sql);

        return $result !== false ? (string)$result : $default;
    }

    public function getAll(): array
    {
        $sql = 'SELECT `config_key`, `config_value` FROM `' . $this->table() . '`';
        $rows = $this->db()->executeS($sql);

        $config = [];
        if (is_array($rows)) {
            foreach ($rows as $row) {
                $config[$row['config_key']] = $row['config_value'];
            }
        }

        return $config;
    }

    public function set(string $key, string $value): void
    {
        $this->db()->insert(
            'stats_master_config',
        [
            'config_key' => pSQL($key),
            'config_value' => pSQL($value),
        ],
            false,
            true,
            \Db::ON_DUPLICATE_KEY
        );
    }

    public function setMany(array $values): void
    {
        foreach ($values as $key => $value) {
            $this->set($key, (string)$value);
        }
    }
}