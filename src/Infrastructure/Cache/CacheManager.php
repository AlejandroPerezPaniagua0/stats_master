<?php

declare(strict_types=1);

namespace StatsMaster\Infrastructure\Cache;

/**
 * Simple filesystem cache for analytics data.
 */
final class CacheManager
{
    private string $cacheDir;

    public function __construct(string $cacheDir)
    {
        $this->cacheDir = rtrim($cacheDir, '/');
    }

    public function get(string $key): ?array
    {
        $path = $this->path($key);
        if (!file_exists($path)) {
            return null;
        }

        $data = json_decode(file_get_contents($path), true);
        if (!is_array($data) || !isset($data['expires_at'], $data['value'])) {
            return null;
        }

        if (time() > $data['expires_at']) {
            @unlink($path);
            return null;
        }

        return $data['value'];
    }

    public function set(string $key, array $value, int $ttl = 21600): void
    {
        if (!is_dir($this->cacheDir)) {
            @mkdir($this->cacheDir, 0775, true);
        }

        $payload = json_encode([
            'expires_at' => time() + $ttl,
            'value' => $value,
        ], JSON_THROW_ON_ERROR);

        file_put_contents($this->path($key), $payload, LOCK_EX);
    }

    public function invalidate(string $key): void
    {
        $path = $this->path($key);
        if (file_exists($path)) {
            @unlink($path);
        }
    }

    public function flush(): void
    {
        if (!is_dir($this->cacheDir)) {
            return;
        }

        $files = glob($this->cacheDir . '/*.cache');
        foreach ($files as $file) {
            @unlink($file);
        }
    }

    private function path(string $key): string
    {
        return $this->cacheDir . '/' . md5($key) . '.cache';
    }
}
