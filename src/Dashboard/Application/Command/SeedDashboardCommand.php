<?php

declare(strict_types=1);

namespace App\Dashboard\Application\Command;

use App\Dashboard\Domain\Event\SiteRecordCreated;
use App\Dashboard\Domain\Model\SiteRecord;
use App\Dashboard\Domain\Repository\SiteRecordRepositoryInterface;
use App\Dashboard\Domain\ValueObject\SiteUrl;
use App\Shared\Infrastructure\Monitoring\PerformanceLogger;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\MessageBusInterface;

/**
 * SeedDashboardCommand
 *
 * A CQRS Command (DTO) that carries the intent to seed the dashboard
 * with a batch of site records. It is dispatched onto the command bus
 * and consumed asynchronously by SeedDashboardHandler.
 *
 * Architecture contract:
 *  - This class is IMMUTABLE and carries no behaviour.
 *  - Validation lives in the Handler, not here.
 *  - The command is routed to the async Messenger transport so that
 *    seeding 100 000+ rows never blocks the HTTP request cycle.
 */
final readonly class SeedDashboardCommand
{
    /**
     * @param int      $totalRecords  Total number of SiteRecord aggregates to create.
     *                                Must be > 0. Defaults to 110 000 to satisfy the
     *                                "> 100 000 records" requirement with a safety margin.
     * @param int      $batchSize     How many records are persisted per flush cycle.
     *                                Keeps peak memory bounded regardless of $totalRecords.
     *                                Recommended range: 500 – 2000.
     * @param bool     $dispatchEvents When true the handler dispatches a
     *                                SiteRecordCreated domain event for every aggregate,
     *                                triggering the read-model projection subscriber.
     *                                Set to false for a raw bulk-seed that skips projection
     *                                (useful for initial data-warehouse loads).
     * @param string[] $statusPool    Weighted pool of status strings. The handler draws
     *                                from this pool uniformly at random, so repeating a
     *                                value increases its probability.
     *                                Default: ~60 % up, ~25 % degraded, ~15 % down.
     */
    public function __construct(
        public int   $totalRecords   = 110_000,
        public int   $batchSize      = 1_000,
        public bool  $dispatchEvents = true,
        public array $statusPool     = [
            'up',
            'up',
            'up',
            'up',
            'up',
            'up',          // 6 / 10 → 60 %
            'degraded',
            'degraded',
            'degraded',             // 3 / 10 → 30 %  (split below)
            'down',                                         // 1 / 10 → 10 %
        ],
    ) {}
}



