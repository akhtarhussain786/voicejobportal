<?php
declare(strict_types=1);

namespace App\Core;

class RateLimiter {
    private string $storageDir;

    public function __construct(?string $storageDir = null) {
        $this->storageDir = $storageDir ?: sys_get_temp_dir() . '/vjp_rate_limits';
        if (!is_dir($this->storageDir)) {
            @mkdir($this->storageDir, 0777, true);
        }
    }

    private function getFilePath(string $key): string {
        $safeKey = md5($key);
        return $this->storageDir . '/' . $safeKey . '.json';
    }

    public function tooManyAttempts(string $key, int $maxAttempts, int $decaySeconds): bool {
        $file = $this->getFilePath($key);
        if (!file_exists($file)) {
            return false;
        }

        $data = json_decode((string)file_get_contents($file), true);
        if (!$data || !isset($data['expires_at']) || !isset($data['attempts'])) {
            return false;
        }

        if (time() > $data['expires_at']) {
            @unlink($file);
            return false;
        }

        return $data['attempts'] >= $maxAttempts;
    }

    public function hit(string $key, int $decaySeconds = 600): int {
        $file = $this->getFilePath($key);
        $now = time();

        if (file_exists($file)) {
            $data = json_decode((string)file_get_contents($file), true);
            if ($data && isset($data['expires_at']) && $now <= $data['expires_at']) {
                $data['attempts'] = ($data['attempts'] ?? 0) + 1;
                file_put_contents($file, json_encode($data), LOCK_EX);
                return $data['attempts'];
            }
        }

        $data = [
            'attempts'   => 1,
            'expires_at' => $now + $decaySeconds,
            'started_at' => $now,
        ];
        file_put_contents($file, json_encode($data), LOCK_EX);
        return 1;
    }

    public function availableIn(string $key): int {
        $file = $this->getFilePath($key);
        if (!file_exists($file)) {
            return 0;
        }

        $data = json_decode((string)file_get_contents($file), true);
        if (!$data || !isset($data['expires_at'])) {
            return 0;
        }

        $remaining = $data['expires_at'] - time();
        return max(0, $remaining);
    }

    public function clear(string $key): void {
        $file = $this->getFilePath($key);
        if (file_exists($file)) {
            @unlink($file);
        }
    }
}
