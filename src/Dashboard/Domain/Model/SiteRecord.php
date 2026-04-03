<?php
// src/Dashboard/Domain/Model/SiteRecord.php
declare(strict_types=1);

namespace App\Dashboard\Domain\Model;

use App\Dashboard\Domain\Event\SiteRecordCreated;
use App\Dashboard\Domain\ValueObject\SiteUrl;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'site_records')]
#[ORM\Index(columns: ['status'], name: 'idx_status')]
#[ORM\Index(columns: ['created_at'], name: 'idx_created_at')]
class SiteRecord
{
    /** @var list<object> */
    private array $domainEvents = [];

    #[ORM\Id]
    #[ORM\Column(type: 'string', length: 36)]
    private string $id;

    #[ORM\Column(type: 'string', length: 255)]
    private string $url;

    #[ORM\Column(type: 'string', length: 50)]
    private string $status;

    #[ORM\Column(type: 'integer')]
    private int $responseTime;

    #[ORM\Column(type: 'datetime_immutable', name: 'created_at')]
    private \DateTimeImmutable $createdAt;

    private function __construct(
        string $id,
        SiteUrl $url,
        string $status,
        int $responseTimeMs,
    ) {
        $this->id           = $id;
        $this->url          = (string) $url;
        $this->status       = $status;
        $this->responseTime = $responseTimeMs;
        $this->createdAt    = new \DateTimeImmutable();

        $this->domainEvents[] = new SiteRecordCreated($id, (string) $url, $status, $responseTimeMs);
    }

    public static function create(
        string $id,
        SiteUrl $url,
        string $status,
        int $responseTimeMs,
    ): self {
        return new self($id, $url, $status, $responseTimeMs);
    }

    /** @return list<object> */
    public function pullDomainEvents(): array
    {
        $events             = $this->domainEvents;
        $this->domainEvents = [];
        return $events;
    }

    public function getId(): string
    {
        return $this->id;
    }
    public function getUrl(): string
    {
        return $this->url;
    }
    public function getStatus(): string
    {
        return $this->status;
    }
    public function getResponseTime(): int
    {
        return $this->responseTime;
    }
    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }
}
