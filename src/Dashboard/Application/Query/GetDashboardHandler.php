<?php
// src/Dashboard/Application/Query/GetDashboardHandler.php
declare(strict_types=1);

namespace App\Dashboard\Application\Query;

use App\Dashboard\Application\DTO\DashboardRowDTO;
use App\Dashboard\Infrastructure\Persistence\DashboardReadModelRepository;
use App\Shared\Infrastructure\Monitoring\PerformanceLogger;
use Psr\Cache\CacheItemPoolInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final class GetDashboardHandler
{
    public function __construct(
        private readonly DashboardReadModelRepository $readRepo,
        private readonly CacheItemPoolInterface       $cache,
        private readonly PerformanceLogger            $logger,
    ) {}

    /** @return array{items: list<DashboardRowDTO>, total: int} */
    public function __invoke(GetDashboardQuery $query): array
    {
        $cacheKey = $this->buildCacheKey($query);
        $item     = $this->cache->getItem($cacheKey);

        if ($item->isHit()) {
            $this->logger->info('dashboard.cache_hit', ['key' => $cacheKey]);
            /** @var array{items: list<DashboardRowDTO>, total: int} */
            return $item->get();
        }

        $timer  = $this->logger->startTimer('dashboard.query');
        $result = $this->readRepo->findPaginated($query);
        $this->logger->stopTimer($timer, [
            'page'    => $query->page,
            'limit'   => $query->limit,
            'rows'    => count($result['items']),
        ]);

        $item->set($result)->expiresAfter(30);
        $this->cache->save($item);

        return $result;
    }

    private function buildCacheKey(GetDashboardQuery $q): string
    {
        return sprintf(
            'dashboard_v1_%d_%d_%s_%s_%s',
            $q->page,
            $q->limit,
            $q->sortBy,
            $q->direction,
            $q->statusFilter ?? 'all',
        );
    }
}
