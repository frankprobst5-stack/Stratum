<?php

declare(strict_types=1);

namespace Tests\Core;

use PHPUnit\Framework\TestCase;
use Stratum\Core\TimeAgo;

final class TimeAgoTest extends TestCase
{
    public function testJustNowForSecondsAgo(): void
    {
        $now = new \DateTimeImmutable('2026-07-24 12:00:00');
        $this->assertSame('just now', TimeAgo::format('2026-07-24 11:59:45', $now));
    }

    public function testMinutesAgoSingularAndPlural(): void
    {
        $now = new \DateTimeImmutable('2026-07-24 12:00:00');
        $this->assertSame('1 minute ago', TimeAgo::format('2026-07-24 11:59:00', $now));
        $this->assertSame('5 minutes ago', TimeAgo::format('2026-07-24 11:55:00', $now));
    }

    public function testHoursAgo(): void
    {
        $now = new \DateTimeImmutable('2026-07-24 12:00:00');
        $this->assertSame('1 hour ago', TimeAgo::format('2026-07-24 11:00:00', $now));
        $this->assertSame('3 hours ago', TimeAgo::format('2026-07-24 09:00:00', $now));
    }

    public function testDaysAgo(): void
    {
        $now = new \DateTimeImmutable('2026-07-24 12:00:00');
        $this->assertSame('1 day ago', TimeAgo::format('2026-07-23 12:00:00', $now));
        $this->assertSame('5 days ago', TimeAgo::format('2026-07-19 12:00:00', $now));
    }

    /** Beyond MAX_DAYS_RELATIVE (30), falls back to a plain date rather than "45 days ago." */
    public function testFallsBackToPlainDateBeyondThreshold(): void
    {
        $now = new \DateTimeImmutable('2026-07-24 12:00:00');
        $this->assertSame('Jun 9, 2026', TimeAgo::format('2026-06-09 12:00:00', $now));
    }
}
