<?php
// tests/Unit/Dashboard/Application/GetDashboardHandlerTest.php
declare(strict_types=1);

namespace Tests\Unit\Dashboard\Application;

use App\Dashboard\Application\DTO\DashboardRowDTO;
use App\Dashboard\Application\Query\GetDashboardHandler;
use App\Dashboard\Application\Query\GetDashboardQuery;
use App\Dashboard\Infrastructure\Persistence\DashboardReadModelRepository;
use App\Shared\Infrastructure\Monitoring\PerformanceLogger;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Cache\CacheItemInterface;
use Psr\Cache\CacheItemPoolInterface;

final class GetDashboardHandlerTest extends TestCase
{
    private DashboardReadModelRepository&MockObject $repo;
    private CacheItemPoolInterface&MockObject       $cache;
    private PerformanceLogger&MockObject            $logger;
    private GetDashboardHandler                     $handler;

    protected function setUp(): void
    {
        $this->repo    = $this->createMock(DashboardReadModelRepository::class);
        $this->cache   = $this->createMock(CacheItemPoolInterface::class);
        $this->logger  = $this->createMock(PerformanceLogger::class);
        $this->handler = new GetDashboardHandler($this->repo, $this->cache, $this->logger);
    }

    public function test_returns_cached_result_on_hit(): void
    {
        $expected = ['items' => [$this->makeDTO()], 'total' => 1];

        $cacheItem = $this->createMock(CacheItemInterface::class);
        $cacheItem->method('isHit')->willReturn(true);
        $cacheItem->method('get')->willReturn($expected);

        $this->cache->method('getItem')->willReturn($cacheItem);

        $this->repo->expects($this->never())->method('findPaginated');
        $this->logger->expects($this->once())->method('info')
            ->with('dashboard.cache_hit', $this->arrayHasKey('key'));

        $result = ($this->handler)(new GetDashboardQuery());

        self::assertSame($expected, $result);
    }

    public function test_queries_repo_and_populates_cache_on_miss(): void
    {
        $expected  = ['items' => [$this->makeDTO()], 'total' => 1];
        $cacheItem = $this->createMock(CacheItemInterface::class);

        $cacheItem->method('isHit')->willReturn(false);
        $cacheItem->expects($this->once())->method('set')->with($expected)->willReturnSelf();
        $cacheItem->expects($this->once())->method('expiresAfter')->with(30)->willReturnSelf();

        $this->cache->method('getItem')->willReturn($cacheItem);
        $this->cache->expects($this->once())->method('save');

        $this->repo->expects($this->once())
            ->method('findPaginated')
            ->willReturn($expected);

        $this->logger->expects($this->once())->method('startTimer');
        $this->logger->expects($this->once())->method('stopTimer');

        $result = ($this->handler)(new GetDashboardQuery());

        self::assertSame($expected, $result);
    }

    public function test_applies_status_filter_in_query(): void
    {
        $query     = new GetDashboardQuery(statusFilter: 'up');
        $expected  = ['items' => [], 'total' => 0];
        $cacheItem = $this->createMock(CacheItemInterface::class);

        $cacheItem->method('isHit')->willReturn(false);
        $cacheItem->method('set')->willReturnSelf();
        $cacheItem->method('expiresAfter')->willReturnSelf();
        $this->cache->method('getItem')->willReturn($cacheItem);

        $this->repo->expects($this->once())
            ->method('findPaginated')
            ->with($this->callback(
                static fn(GetDashboardQuery $q) => $q->statusFilter === 'up'
            ))
            ->willReturn($expected);

        ($this->handler)($query);
    }

    private function makeDTO(): DashboardRowDTO
    {
        return new DashboardRowDTO(
            id: 'uuid-123',
            url: 'https://example.com',
            status: 'up',
            responseTime: 120,
            createdAt: '2024-01-01 00:00:00',
        );
    }
}
