<?php

declare(strict_types=1);

namespace StatsMaster\Domain\Repository;

interface ConfigRepositoryInterface
{
    public function get(string $key, ?string $default = null): ?string;

    public function getAll(): array;

    public function set(string $key, string $value): void;

    public function setMany(array $values): void;
}
