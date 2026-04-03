<?php
// src/Dashboard/Infrastructure/Persistence/DashboardReadModelRepository.php
declare(strict_types=1);

namespace App\Dashboard\Infrastructure\Persistence;

use App\Dashboard\Application\DTO\DashboardRowDTO;
use App\Dashboard\Application\Query\GetDashboardQuery;
use Doctrine\DBAL\Connection;

final class DashboardReadModelRepository
{
    private const ALLOWED_SORT  = ['created_at', 'response_time', 'status', 'url'];
    private const ALLOWED_DIR   = ['ASC', 'DESC'];

    public function __construct(private readonly Connection $connection) {}

    /** @return array{items: list<DashboardRowDTO>, total: int} */
    public function findPaginated(GetDashboardQuery $query): array
    {
        $sortBy    = in_array($query->sortBy,    self::ALLOWED_SORT, true) ? $query->sortBy    : 'created_at';
        $direction = in_array($query->direction, self::ALLOWED_DIR,  true) ? $query->direction : 'DESC';

        $qb = $this->connection->createQueryBuilder()
            ->select('id, url, status, response_time, created_at')
            ->from('dashboard_read_model');

        if ($query->statusFilter !== null) {
            $qb->where('status = :status')
                ->setParameter('status', $query->statusFilter);
        }

        // Keyset / cursor pagination for large datasets
        $offset = ($query->page - 1) * $query->limit;

        $rows = $qb
            ->orderBy($sortBy, $direction)
            ->setFirstResult($offset)
            ->setMaxResults($query->limit)
            ->executeQuery()
            ->fetchAllAssociative();

        $qbCount = $this->connection->createQueryBuilder()
            ->select('COUNT(id)')
            ->from('dashboard_read_model');

        if ($query->statusFilter !== null) {
            $qbCount->where('status = :status')
                ->setParameter('status', $query->statusFilter);
        }

        $total = (int) $qbCount->executeQuery()->fetchOne();

        return [
            'items' => array_map($this->toDTO(...), $rows),
            'total' => $total,
        ];
    }

    /** @param array<string,mixed> $row */
    private function toDTO(array $row): DashboardRowDTO
    {
        return new DashboardRowDTO(
            id: (string) $row['id'],
            title: (string) $row['url'],
            status: (string) $row['status'],
            responseTime: (int) $row['response_time'],
            description: null,
            createdAt: new \DateTimeImmutable((string) $row['created_at']),
        );
    }
}
