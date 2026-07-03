<?php

class RateLimiter
{
    public static function guard(string $scope, int $maxAttempts = 5, int $windowSeconds = 60): bool
    {
        $ip = self::getClientIp();
        $now = time();
        $key = $scope . '|' . $ip;

        $attempts = self::readAttempts();
        $windowStart = $now - $windowSeconds;

        $attempts[$key] = array_values(array_filter(
            $attempts[$key] ?? [],
            static fn (int $attemptTime): bool => $attemptTime > $windowStart
        ));

        if (count($attempts[$key]) >= $maxAttempts) {
            Flight::json([
                'success' => false,
                'message' => 'Trop de tentatives. Réessayez dans une minute.'
            ], 429);

            return false;
        }

        $attempts[$key][] = $now;

        self::writeAttempts($attempts);

        return true;
    }

    private static function getClientIp(): string
    {
        $requestIp = Flight::request()->ip ?? '';

        if ($requestIp !== '') {
            return $requestIp;
        }

        return $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    }

    private static function getStoragePath(): string
    {
        return rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'runes-et-destin-rate-limits.json';
    }

    private static function readAttempts(): array
    {
        $path = self::getStoragePath();
        $contents = '';

        if (!file_exists($path)) {
            return [];
        }

        $handle = fopen($path, 'r');

        if ($handle === false) {
            return [];
        }

        try {
            if (!flock($handle, LOCK_SH)) {
                return [];
            }

            $contents = stream_get_contents($handle);
            flock($handle, LOCK_UN);
        } finally {
            fclose($handle);
        }

        if ($contents === false || $contents === '') {
            return [];
        }

        $decoded = json_decode($contents, true);

        return is_array($decoded) ? $decoded : [];
    }

    private static function writeAttempts(array $attempts): void
    {
        $path = self::getStoragePath();
        $handle = fopen($path, 'c+');

        if ($handle === false) {
            return;
        }

        try {
            if (!flock($handle, LOCK_EX)) {
                return;
            }

            ftruncate($handle, 0);
            rewind($handle);
            fwrite($handle, json_encode($attempts, JSON_THROW_ON_ERROR));
            fflush($handle);
            flock($handle, LOCK_UN);
        } finally {
            fclose($handle);
        }
    }
}