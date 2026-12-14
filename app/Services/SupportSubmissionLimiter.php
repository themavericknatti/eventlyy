<?php

namespace App\Services;

use Ace\Application;
use RuntimeException;

class SupportSubmissionLimiter
{
    private const WINDOW_SECONDS = 3600;
    private const MAX_PER_IP = 5;
    private const MAX_PER_EMAIL = 2;

    private string $cacheDirectory;

    public function __construct(?string $cacheDirectory = null)
    {
        $this->cacheDirectory = $cacheDirectory
            ?? Application::$ROOT_DIR . '/storage/cache/support-submissions';
    }

    public function isAllowed(string $ipAddress, string $email): bool
    {
        $ip = filter_var($ipAddress, FILTER_VALIDATE_IP) ? $ipAddress : 'unknown';
        $ipCount = $this->recordAttempt('ip', $ip);

        if ($ipCount > self::MAX_PER_IP) {
            $this->cleanupExpiredFiles();
            return false;
        }

        $emailCount = $this->recordAttempt('email', strtolower(trim($email)));
        $this->cleanupExpiredFiles();

        return $emailCount <= self::MAX_PER_EMAIL;
    }

    private function recordAttempt(string $type, string $identity): int
    {
        if (!is_dir($this->cacheDirectory)
            && !mkdir($this->cacheDirectory, 0750, true)
            && !is_dir($this->cacheDirectory)) {
            throw new RuntimeException('Unable to create the support rate-limit cache.');
        }

        $key = hash('sha256', $type . ':' . $identity);
        $path = $this->cacheDirectory . DIRECTORY_SEPARATOR . $key . '.limit';
        $handle = fopen($path, 'c+');

        if ($handle === false) {
            throw new RuntimeException('Unable to open the support rate-limit cache.');
        }
        if (!flock($handle, LOCK_EX)) {
            fclose($handle);
            throw new RuntimeException('Unable to lock the support rate-limit cache.');
        }

        try {
            rewind($handle);
            $contents = stream_get_contents($handle);
            if ($contents === false) {
                throw new RuntimeException('Unable to read the support rate-limit cache.');
            }

            $now = time();
            $parts = explode(':', trim($contents), 2);
            $windowStart = $now;
            $count = 1;

            if (count($parts) === 2 && ctype_digit($parts[0]) && ctype_digit($parts[1])) {
                $savedStart = (int)$parts[0];
                $savedCount = (int)$parts[1];
                if ($now >= $savedStart && ($now - $savedStart) < self::WINDOW_SECONDS) {
                    $windowStart = $savedStart;
                    $count = $savedCount + 1;
                }
            }

            $record = $windowStart . ':' . $count;
            if (!ftruncate($handle, 0) || !rewind($handle)
                || fwrite($handle, $record) !== strlen($record)
                || !fflush($handle)) {
                throw new RuntimeException('Unable to update the support rate-limit cache.');
            }

            return $count;
        } finally {
            flock($handle, LOCK_UN);
            fclose($handle);
        }
    }

    private function cleanupExpiredFiles(): void
    {
        if (mt_rand(1, 200) !== 1) {
            return;
        }

        $files = glob($this->cacheDirectory . DIRECTORY_SEPARATOR . '*.limit');
        if ($files === false) {
            return;
        }

        $expiredBefore = time() - (self::WINDOW_SECONDS * 2);
        foreach ($files as $file) {
            $modifiedAt = is_file($file) ? filemtime($file) : false;
            if ($modifiedAt !== false && $modifiedAt < $expiredBefore) {
                unlink($file);
            }
        }
    }
}
