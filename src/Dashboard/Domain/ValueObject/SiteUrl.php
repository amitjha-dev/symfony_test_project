<?php
// src/Dashboard/Domain/ValueObject/SiteUrl.php
declare(strict_types=1);

namespace App\Dashboard\Domain\ValueObject;

final class SiteUrl
{
    private string $value;

    public function __construct(string $url)
    {
        if (!filter_var($url, FILTER_VALIDATE_URL)) {
            throw new \InvalidArgumentException("Invalid URL: {$url}");
        }
        $this->value = $url;
    }

    public function __toString(): string
    {
        return $this->value;
    }
    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }
}
