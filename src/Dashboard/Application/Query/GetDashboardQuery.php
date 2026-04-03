<?php
// src/Dashboard/Application/Query/GetDashboardQuery.php
declare(strict_types=1);

namespace App\Dashboard\Application\Query;

final readonly class GetDashboardQuery
{
    public function __construct(
        public int    $page        = 1,
        public int    $limit       = 50,
        public string $sortBy      = 'created_at',
        public string $direction   = 'DESC',
        public ?string $statusFilter = null,
    ) {}
}
