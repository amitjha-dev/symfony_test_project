<?php
// src/Dashboard/Infrastructure/ReadModel/DashboardReadModel.php
declare(strict_types=1);

namespace App\Dashboard\Infrastructure\ReadModel;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'dashboard_read_model')]
#[ORM\Index(columns: ['status'],        name: 'rm_idx_status')]
#[ORM\Index(columns: ['created_at'],    name: 'rm_idx_created')]
#[ORM\Index(columns: ['response_time'], name: 'rm_idx_resp_time')]
class DashboardReadModel
{
    #[ORM\Id]
    #[ORM\Column(type: 'string', length: 36)]
    private string $id;

    #[ORM\Column(type: 'string', length: 255)]
    private string $url;

    #[ORM\Column(type: 'string', length: 50)]
    private string $status;

    #[ORM\Column(type: 'integer', name: 'response_time')]
    private int $responseTime;

    #[ORM\Column(type: 'datetime_immutable', name: 'created_at')]
    private \DateTimeImmutable $createdAt;

    public function __construct(
        string $id,
        string $url,
        string $status,
        int $responseTime,
        \DateTimeImmutable $createdAt,
    ) {
        $this->id           = $id;
        $this->url          = $url;
        $this->status       = $status;
        $this->responseTime = $responseTime;
        $this->createdAt    = $createdAt;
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
