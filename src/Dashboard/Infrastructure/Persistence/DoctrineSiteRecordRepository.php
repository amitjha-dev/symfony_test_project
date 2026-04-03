<?php

declare(strict_types=1);

namespace App\Dashboard\Infrastructure\Persistence;

use App\Dashboard\Domain\Model\SiteRecord;
use App\Dashboard\Domain\Repository\SiteRecordRepositoryInterface;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<SiteRecord>
 */
class DoctrineSiteRecordRepository extends ServiceEntityRepository implements SiteRecordRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, SiteRecord::class);
    }

    public function save(SiteRecord $record): void
    {
        $this->getEntityManager()->persist($record);
    }

    public function findById(string $id): ?SiteRecord
    {
        return $this->find($id);
    }

    /**
     * @return list<SiteRecord>
     */
    public function findByStatus(string $status, int $limit = 100, int $offset = 0): array
    {
        return $this->findBy(['status' => $status], null, $limit, $offset);
    }

    public function remove(SiteRecord $record): void
    {
        $this->getEntityManager()->remove($record);
    }

    /**
     * Optional implementation overriding the parent ServiceEntityRepository.
     * The parent method defines `count(array $criteria = [])` which technically 
     * satisfies `count()` without arguments in the SiteRecordRepositoryInterface.
     * We override it here cleanly to use DQL directly if there are no criteria.
     */
    public function count(array $criteria = []): int
    {
        if (empty($criteria)) {
            return (int) $this->createQueryBuilder('s')
                ->select('COUNT(s.id)')
                ->getQuery()
                ->getSingleScalarResult();
        }

        return parent::count($criteria);
    }

    public function countByStatus(string $status): int
    {
        return (int) $this->createQueryBuilder('s')
            ->select('COUNT(s.id)')
            ->where('s.status = :status')
            ->setParameter('status', $status)
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function flush(): void
    {
        $this->getEntityManager()->flush();
    }

    public function clear(): void
    {
        $this->getEntityManager()->clear();
    }
}
