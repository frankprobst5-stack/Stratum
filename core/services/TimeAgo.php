<?php

declare(strict_types=1);

namespace Stratum\Core;

/**
 * Pure relative-time formatter — no DB, no timezone lookup (dates in this
 * app are always already stored/compared as MySQL DATETIME in the site's
 * configured APP_TIMEZONE, same "no PHP-vs-MySQL mismatch" discipline
 * core/bootstrap.php's own docblock establishes), matching Slug's shape
 * as a stateless static helper promoted to core/ once contribution cards
 * became the first of what will likely be several callers needing this.
 */
final class TimeAgo
{
    /** Beyond this, a relative phrase stops being useful — falls back to a plain date instead of "3 months ago." */
    private const MAX_DAYS_RELATIVE = 30;

    public static function format(string $mysqlDatetime, ?\DateTimeImmutable $now = null): string
    {
        $then = new \DateTimeImmutable($mysqlDatetime);
        $now ??= new \DateTimeImmutable();
        $seconds = max(0, $now->getTimestamp() - $then->getTimestamp());

        if ($seconds < 60) {
            return 'just now';
        }

        $minutes = intdiv($seconds, 60);
        if ($minutes < 60) {
            return self::plural($minutes, 'minute');
        }

        $hours = intdiv($minutes, 60);
        if ($hours < 24) {
            return self::plural($hours, 'hour');
        }

        $days = intdiv($hours, 24);
        if ($days < self::MAX_DAYS_RELATIVE) {
            return self::plural($days, 'day');
        }

        return $then->format('M j, Y');
    }

    private static function plural(int $count, string $unit): string
    {
        return $count . ' ' . $unit . ($count === 1 ? '' : 's') . ' ago';
    }
}
