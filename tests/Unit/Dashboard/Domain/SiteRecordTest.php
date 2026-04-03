<?php
// tests/Unit/Dashboard/Domain/SiteRecordTest.php
declare(strict_types=1);

namespace Tests\Unit\Dashboard\Domain;

use App\Dashboard\Domain\Event\SiteRecordCreated;
use App\Dashboard\Domain\Model\SiteRecord;
use App\Dashboard\Domain\ValueObject\SiteUrl;
use PHPUnit\Framework\TestCase;

final class SiteRecordTest extends TestCase
{
    public function test_create_raises_domain_event(): void
    {
        $record = SiteRecord::create(
            id: 'uuid-1',
            url: new SiteUrl('https://example.com'),
            status: 'up',
            responseTimeMs: 180,
        );

        $events = $record->pullDomainEvents();

        self::assertCount(1, $events);
        self::assertInstanceOf(SiteRecordCreated::class, $events[0]);
        self::assertSame('uuid-1', $events[0]->recordId);
        self::assertSame('up',     $events[0]->status);
    }

    public function test_pull_domain_events_clears_the_list(): void
    {
        $record = SiteRecord::create('uuid-2', new SiteUrl('https://x.com'), 'down', 900);

        $record->pullDomainEvents();

        self::assertEmpty($record->pullDomainEvents());
    }

    public function test_invalid_url_throws_exception(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new SiteUrl('not-a-url');
    }
}
