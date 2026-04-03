<?php
// src/Dashboard/Domain/Event/SiteRecordCreated.php
declare(strict_types=1);

namespace App\Dashboard\Domain\Event;

final readonly class SiteRecordCreated
{
    public \DateTimeImmutable $occurredAt;

    public function __construct(
        public string $recordId,
        public string $url,
        public string $status,
        public int    $responseTime,
    ) {
        $this->occurredAt = new \DateTimeImmutable();
    }
}
