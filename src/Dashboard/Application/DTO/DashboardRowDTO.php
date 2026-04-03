<?php

namespace App\Dashboard\Application\DTO;

/**
 * Data Transfer Object for a row in a dashboard.
 * Feel free to add or modify properties based on your specific dashboard requirements.
 */
readonly class DashboardRowDTO
{
    public function __construct(
        public string $id,
        public string $title,
        public string $status,
        public int $responseTime, // in milliseconds
        public ?string $description = null,
        public \DateTimeImmutable $createdAt = new \DateTimeImmutable(),
    ) {
    }

    /**
     * Helper to return a formatted response time label.
     */
    public function responseTimeLabel(): string
    {
        if ($this->responseTime < 100) {
            return 'Fast (' . $this->responseTime . 'ms)';
        }

        if ($this->responseTime < 500) {
            return 'Normal (' . $this->responseTime . 'ms)';
        }

        return 'Slow (' . $this->responseTime . 'ms)';
    }

    /**
     * Helper to return a CSS class or badge string based on the status.
     */
    public function statusBadge(): string
    {
        return match (strtolower($this->status)) {
            'up', 'active', 'success', 'completed' => 'bg-success',
            'degraded', 'pending', 'in_progress', 'warning' => 'bg-warning text-dark',
            'down', 'failed', 'error', 'inactive' => 'bg-danger',
            default => 'bg-secondary',
        };
    }
}
