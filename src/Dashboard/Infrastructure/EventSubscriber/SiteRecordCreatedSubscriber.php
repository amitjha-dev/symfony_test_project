<?php
// src/Dashboard/Infrastructure/EventSubscriber/SiteRecordCreatedSubscriber.php
declare(strict_types=1);

namespace App\Dashboard\Infrastructure\EventSubscriber;

use App\Dashboard\Domain\Event\SiteRecordCreated;
use App\Dashboard\Infrastructure\ReadModel\DashboardReadModel;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Cache\CacheItemPoolInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final class SiteRecordCreatedSubscriber
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly CacheItemPoolInterface $cache,
        private readonly LoggerInterface        $logger,
    ) {}

    public function __invoke(SiteRecordCreated $event): void
    {
        $this->logger->info('Projecting SiteRecordCreated', [
            'id'     => $event->recordId,
            'url'    => $event->url,
            'status' => $event->status,
        ]);

        $model = new DashboardReadModel(
            id: $event->recordId,
            url: $event->url,
            status: $event->status,
            responseTime: $event->responseTime,
            createdAt: $event->occurredAt,
        );

        $this->em->persist($model);
        $this->em->flush();

        // Bust all dashboard cache keys (tag-based invalidation)
        $this->cache->deleteItems(
            array_map(
                static fn(int $p) => "dashboard_v1_{$p}_50_created_at_DESC_all",
                range(1, 5)
            )
        );

        $this->logger->info('Read model projected and cache invalidated', [
            'record_id' => $event->recordId,
        ]);
    }
}
