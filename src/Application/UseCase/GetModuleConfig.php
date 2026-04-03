<?php

declare(strict_types=1);

namespace StatsMaster\Application\UseCase;

use StatsMaster\Domain\Repository\ConfigRepositoryInterface;

final class GetModuleConfig
{
    public function __construct(
        private ConfigRepositoryInterface $configRepository,
    ) {}

    public function execute(): array
    {
        return $this->configRepository->getAll();
    }

    public function get(string $key, ?string $default = null): ?string
    {
        return $this->configRepository->get($key, $default);
    }
}
