<?php

declare(strict_types=1);

namespace App\Dashboard\Domain\Repository;

use App\Dashboard\Domain\Model\SiteRecord;

/**
 * SiteRecordRepositoryInterface
 *
 * Domain-facing contract for the SiteRecord aggregate store.
 *
 * Architecture rules enforced here:
 *  - Lives in the Domain layer → zero infrastructure imports.
 *  - Returns/accepts only domain types (SiteRecord, primitives).
 *  - Persistence technology (Doctrine, DBAL, in-memory) is an
 *    Infrastructure concern; this interface knows nothing of it.
 *  - flush() and clear() are exposed so the Application layer
 *    can control unit-of-work boundaries during batch operations
 *    (e.g. SeedDashboardHandler) without leaking EntityManager.
 */
interface SiteRecordRepositoryInterface
{
    /**
     * Persist a SiteRecord aggregate into the unit of work.
     *
     * Does NOT flush to the database immediately.
     * Call flush() when the batch boundary is reached.
     */
    public function save(SiteRecord $record): void;

    /**
     * Find a single SiteRecord by its identity.
     *
     * Returns null when no aggregate with the given ID exists,
     * following the Null-Object / Option pattern preferred over
     * throwing a domain exception on a simple lookup miss.
     */
    public function findById(string $id): ?SiteRecord;

    /**
     * Find all SiteRecords that match a given status.
     *
     * @param  string          $status   e.g. 'up' | 'down' | 'degraded'
     * @param  int<1, max>     $limit    Maximum rows to return.
     * @param  int<0, max>     $offset   Zero-based row offset for pagination.
     * @return list<SiteRecord>
     */
    public function findByStatus(string $status, int $limit = 100, int $offset = 0): array;

    /**
     * Remove a SiteRecord aggregate from the store.
     *
     * Marks the entity for deletion in the unit of work.
     * Requires a subsequent flush() to propagate to the database.
     */
    public function remove(SiteRecord $record): void;

    /**
     * Count all persisted SiteRecord aggregates.
     *
     * Used for health checks and dashboard totals without
     * loading any aggregate into memory.
     */
    public function count(): int;

    /**
     * Count SiteRecord aggregates matching a given status.
     *
     * @param string $status e.g. 'up' | 'down' | 'degraded'
     */
    public function countByStatus(string $status): int;

    /**
     * Flush the current unit of work to the database.
     *
     * Called explicitly by Application-layer handlers at
     * batch boundaries to control transaction granularity.
     * Never call inside a domain service.
     */
    public function flush(): void;

    /**
     * Clear the identity map / first-level cache.
     *
     * Must be called after every flush() during bulk operations
     * (e.g. SeedDashboardHandler) to prevent unbounded memory
     * growth from the ORM holding all hydrated aggregates.
     *
     * After clear(), previously fetched SiteRecord references
     * become detached and must not be used.
     */
    public function clear(): void;
}
