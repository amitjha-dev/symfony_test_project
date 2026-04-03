<?php
// src/Shared/Infrastructure/Monitoring/PerformanceLogger.php
declare(strict_types=1);

namespace App\Shared\Infrastructure\Monitoring;

use Psr\Log\LoggerInterface;
use Symfony\Component\Stopwatch\Stopwatch;
use Symfony\Component\Stopwatch\StopwatchEvent;

final class PerformanceLogger
{
    private Stopwatch $stopwatch;

    public function __construct(private readonly LoggerInterface $logger)
    {
        $this->stopwatch = new Stopwatch(true);
    }

    public function startTimer(string $name): string
    {
        $this->stopwatch->start($name);
        return $name;
    }

    /** @param array<string,mixed> $context */
    public function stopTimer(string $name, array $context = []): void
    {
        $event = $this->stopwatch->stop($name);
        $this->log($name, $event, $context);
    }

    /** @param array<string,mixed> $context */
    public function info(string $message, array $context = []): void
    {
        $this->logger->info($message, $context);
    }

    /** @param array<string,mixed> $context */
    private function log(string $name, StopwatchEvent $event, array $context): void
    {
        $durationMs = $event->getDuration();
        $memoryMb   = round($event->getMemory() / 1_048_576, 2);

        $this->logger->info("performance.{$name}", array_merge($context, [
            'duration_ms' => $durationMs,
            'memory_mb'   => $memoryMb,
        ]));

        if ($durationMs > 500) {
            $this->logger->warning("performance.slow_query.{$name}", array_merge($context, [
                'duration_ms' => $durationMs,
                'threshold'   => 500,
            ]));
        }
    }
}
