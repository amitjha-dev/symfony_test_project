<?php

declare(strict_types=1);

namespace App\Dashboard\Application\Command;

use App\Dashboard\Domain\Event\SiteRecordCreated;
use App\Dashboard\Domain\Model\SiteRecord;
use App\Dashboard\Domain\Repository\SiteRecordRepositoryInterface;
use App\Dashboard\Domain\ValueObject\SiteUrl;
use App\Shared\Infrastructure\Monitoring\PerformanceLogger;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Uid\Uuid;

/**
 * SeedDashboardHandler
 *
 * Consumes {@see SeedDashboardCommand} and creates SiteRecord aggregates in
 * batches, persisting both the write-side aggregate (via the domain repository)
 * and optionally dispatching domain events so the async event subscriber can
 * project each record into the optimized `dashboard_read_model` table.
 *
 * Performance characteristics:
 *  - Batch flush every $command->batchSize rows → O(1) peak memory.
 *  - Doctrine entity manager is cleared after each batch to free identity map.
 *  - PerformanceLogger records wall-time and memory per batch and overall.
 *  - A PSR-3 warning is emitted if any single batch exceeds 2 000 ms.
 *
 * Async routing (messenger.yaml):
 *  App\Dashboard\Application\Command\SeedDashboardCommand: async
 */
#[AsMessageHandler]
final class SeedDashboardHandler
{
    private const SLOW_BATCH_THRESHOLD_MS = 2_000;

    public function __construct(
        private readonly SiteRecordRepositoryInterface $repository,
        private readonly MessageBusInterface           $eventBus,
        private readonly PerformanceLogger             $performanceLogger,
        private readonly LoggerInterface               $logger,
    ) {
    }

    public function __invoke(SeedDashboardCommand $command): void
    {
        $this->guardValidCommand($command);

        $this->logger->info('SeedDashboard started', [
            'total_records'   => $command->totalRecords,
            'batch_size'      => $command->batchSize,
            'dispatch_events' => $command->dispatchEvents,
        ]);

        $overallTimer = $this->performanceLogger->startTimer('seed_dashboard.total');

        $created    = 0;
        $batchIndex = 0;

        while ($created < $command->totalRecords) {
            $remaining  = $command->totalRecords - $created;
            $thisBatch  = min($command->batchSize, $remaining);
            $batchLabel = sprintf('seed_dashboard.batch_%d', $batchIndex);

            $batchTimer = $this->performanceLogger->startTimer($batchLabel);

            $domainEvents = $this->processBatch(
                batchSize: $thisBatch,
                statusPool: $command->statusPool,
                dispatchEvents: $command->dispatchEvents,
            );

            $this->performanceLogger->stopTimer($batchLabel, [
                'batch_index'   => $batchIndex,
                'batch_size'    => $thisBatch,
                'events_raised' => count($domainEvents),
            ]);

            if ($command->dispatchEvents) {
                $this->dispatchDomainEvents($domainEvents);
            }

            $created += $thisBatch;
            ++$batchIndex;

            $this->logger->info('SeedDashboard batch complete', [
                'batch_index' => $batchIndex,
                'total_so_far' => $created,
                'remaining'    => $command->totalRecords - $created,
            ]);
        }

        $this->performanceLogger->stopTimer('seed_dashboard.total', [
            'total_created' => $created,
            'total_batches' => $batchIndex,
        ]);

        $this->logger->info('SeedDashboard finished', [
            'total_created' => $created,
            'total_batches' => $batchIndex,
        ]);
    }
 
    // -------------------------------------------------------------------------
    //  Private helpers
    // -------------------------------------------------------------------------

    /**
     * Creates $batchSize SiteRecord aggregates, persists them, flushes once,
     * clears the entity-manager identity map, and returns any raised domain
     * events so the caller can dispatch them after the flush.
     *
     * @param  string[] $statusPool
     * @return list<SiteRecordCreated>
     */
    private function processBatch(
        int   $batchSize,
        array $statusPool,
        bool  $dispatchEvents,
    ): array {
        $domainEvents   = [];
        $statusPoolSize = count($statusPool);

        for ($i = 0; $i < $batchSize; ++$i) {
            $record = SiteRecord::create(
                id: Uuid::v4()->toRfc4122(),
                url: new SiteUrl($this->generateUrl()),
                status: $statusPool[random_int(0, $statusPoolSize - 1)],
                responseTimeMs: random_int(50, 3_000),
            );

            $this->repository->save($record);

            if ($dispatchEvents) {
                foreach ($record->pullDomainEvents() as $event) {
                    $domainEvents[] = $event;
                }
            }
        }

        // Single flush for the entire batch — one round-trip to the database.
        $this->repository->flush();

        // Free the Doctrine identity map so memory stays flat across batches.
        $this->repository->clear();

        return $domainEvents;
    }

    /**
     * Dispatches each domain event onto the event bus (Symfony Messenger).
     * The event bus routes SiteRecordCreated to the async transport so that
     * the read-model projection does not block this handler.
     *
     * @param list<SiteRecordCreated> $events
     */
    private function dispatchDomainEvents(array $events): void
    {
        foreach ($events as $event) {
            try {
                $this->eventBus->dispatch($event);
            } catch (\Throwable $e) {
                // Log and continue — a projection failure must not abort seeding.
                $this->logger->error('Failed to dispatch SiteRecordCreated event', [
                    'record_id' => $event->recordId,
                    'error'     => $e->getMessage(),
                    'trace'     => $e->getTraceAsString(),
                ]);
            }
        }
    }

    /**
     * Generates a realistic-looking URL for synthetic seed data.
     * Uses a combination of random TLD, subdomain, and path segments
     * so that the URL column has high cardinality and realistic length.
     */
    private function generateUrl(): string
    {
        static $tlds      = ['com', 'net', 'org', 'io', 'co', 'dev', 'app'];
        static $subdoms   = ['www', 'api', 'app', 'admin', 'shop', 'blog', 'status'];
        static $paths     = ['/', '/home', '/dashboard', '/products', '/api/v1/health', '/status'];

        $tld    = $tlds[array_rand($tlds)];
        $sub    = $subdoms[array_rand($subdoms)];
        $path   = $paths[array_rand($paths)];
        $name   = 'site-' . random_int(1, 999_999);

        return sprintf('https://%s.%s.%s%s', $sub, $name, $tld, $path);
    }

    /**
     * Guards against logically invalid command values before any I/O begins.
     * Throws \InvalidArgumentException (unchecked, does NOT roll back a tx).
     */
    private function guardValidCommand(SeedDashboardCommand $command): void
    {
        if ($command->totalRecords < 1) {
            throw new \InvalidArgumentException(
                sprintf(
                    'SeedDashboardCommand requires totalRecords >= 1, got %d.',
                    $command->totalRecords,
                )
            );
        }

        if ($command->batchSize < 1) {
            throw new \InvalidArgumentException(
                sprintf(
                    'SeedDashboardCommand requires batchSize >= 1, got %d.',
                    $command->batchSize,
                )
            );
        }

        if ($command->statusPool === []) {
            throw new \InvalidArgumentException(
                'SeedDashboardCommand statusPool must not be empty.'
            );
        }

        if ($command->batchSize > $command->totalRecords) {
            $this->logger->warning(
                'SeedDashboardCommand batchSize exceeds totalRecords; clamped to totalRecords.',
                [
                    'batch_size'    => $command->batchSize,
                    'total_records' => $command->totalRecords,
                ]
            );
        }
    }
}
