<?php

declare(strict_types=1);

namespace App\Dashboard\Infrastructure\Cache;

use App\Dashboard\Application\Query\GetDashboardHandler;
use App\Dashboard\Application\Query\GetDashboardQuery;
use Symfony\Component\HttpKernel\CacheWarmer\CacheWarmerInterface;

final readonly class DashboardCacheWarmer implements CacheWarmerInterface
{
    public function __construct(
        private GetDashboardHandler $handler,
    ) {
    }

    public function isOptional(): bool
    {
        // Marking as optional means the app still functions perfectly even if this fails or is skipped.
        return true; 
    }

    /**
     * @return string[]
     */
    public function warmUp(string $cacheDir, ?string $buildDir = null): array
    {
        // Pre-warm the first 3 pages of the dashboard into the cache.
        try {
            for ($page = 1; $page <= 3; $page++) {
                $query = new GetDashboardQuery(page: $page);
                $this->handler->__invoke($query);
            }
        } catch (\Throwable $e) {
            // Ignore exceptions during cache buildup (e.g. database unprovisioned in CI/CD)
        }

        return [];
    }
}
