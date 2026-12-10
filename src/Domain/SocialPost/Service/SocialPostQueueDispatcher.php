<?php

declare(strict_types=1);

namespace App\Domain\SocialPost\Service;

use Psr\Log\LoggerInterface;

/**
 * Triggers a non-blocking background CLI queue worker run for immediate social posts.
 * Compatible with Windows (XAMPP) and Linux (Docker/PHP-FPM).
 */
final class SocialPostQueueDispatcher
{
    private const LOCK_FILE = 'social_post_queue_dispatch.lock';
    private const COOLDOWN_SECONDS = 3;

    public function __construct(
        private ?LoggerInterface $logger = null,
    ) {
    }

    public function dispatch(int $batchSize = 10): bool
    {
        if (!$this->acquireCooldownLock()) {
            return false;
        }

        $yiiScript = dirname(__DIR__, 4) . DIRECTORY_SEPARATOR . 'yii';
        if (!is_file($yiiScript)) {
            $this->logger?->warning(sprintf('[SocialPostQueueDispatcher] CLI entrypoint not found at %s.', $yiiScript));
            return false;
        }

        $phpBinary = $this->resolvePhpCliBinary();
        $batch = max(1, $batchSize);

        if (PHP_OS_FAMILY === 'Windows') {
            if (!function_exists('popen')) {
                $this->logger?->warning('[SocialPostQueueDispatcher] popen() is disabled; falling back to scheduled cron.');
                return false;
            }

            $cmd = sprintf(
                'start /B "" %s %s social-post/process-queue --batch-size=%d > NUL 2>&1',
                escapeshellarg($phpBinary),
                escapeshellarg($yiiScript),
                $batch
            );
            $handle = @popen($cmd, 'r');
            if ($handle === false) {
                $this->logger?->warning('[SocialPostQueueDispatcher] Failed to spawn background worker on Windows.');
                return false;
            }
            @pclose($handle);
            return true;
        }

        if (!function_exists('exec')) {
            $this->logger?->warning('[SocialPostQueueDispatcher] exec() is disabled; falling back to scheduled cron.');
            return false;
        }

        $cmd = sprintf(
            '%s %s social-post/process-queue --batch-size=%d > /dev/null 2>&1 &',
            escapeshellarg($phpBinary),
            escapeshellarg($yiiScript),
            $batch
        );
        @exec($cmd);
        return true;
    }

    private function resolvePhpCliBinary(): string
    {
        $binName = PHP_OS_FAMILY === 'Windows' ? 'php.exe' : 'php';
        $candidate = PHP_BINDIR . DIRECTORY_SEPARATOR . $binName;
        if (is_file($candidate) && (PHP_OS_FAMILY === 'Windows' || is_executable($candidate))) {
            return $candidate;
        }

        if (PHP_OS_FAMILY === 'Windows' && is_file(PHP_BINARY)) {
            return PHP_BINARY;
        }

        return 'php';
    }

    private function acquireCooldownLock(): bool
    {
        $lockPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . self::LOCK_FILE;
        if (is_file($lockPath) && (time() - (int) @filemtime($lockPath)) < self::COOLDOWN_SECONDS) {
            return false;
        }

        @touch($lockPath);
        return true;
    }
}
