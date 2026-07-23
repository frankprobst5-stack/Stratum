<?php

declare(strict_types=1);

namespace Stratum\Modules\Presence;

use Stratum\Core\Block;
use Stratum\Core\CardBlock;

/**
 * Lives in services/ (not blocks/) — ModuleManager::boot() only requires
 * services/ and controllers/, same standing gotcha ticker's/notifications'
 * blocks documented. Also placed non-card in the `header` region (the
 * ticker strip) — CardBlock's title/icon/CTA just go unused there, only
 * the front-page column placement ($wrapInCards) ever renders them.
 */
final class WhosOnlineBlock implements Block, CardBlock
{
    public function __construct(private readonly PresenceService $presence)
    {
    }

    /**
     * Numbers only, no username list — dropped 2026-07-23 per direct
     * request ("keep the area simple"), most visible in this block's
     * `header`-region placement right under the banner. The summary
     * itself was already a link to `/online` for anyone who wants the
     * real list, so nothing else needed to stay reachable.
     * @param array<string, mixed> $config
     */
    public function render(array $config): string
    {
        $memberCount = count($this->presence->onlineMembers());
        $guestCount = $this->presence->guestCount();

        $summary = $memberCount . ' member' . ($memberCount === 1 ? '' : 's') . ', ' . $guestCount . ' guest' . ($guestCount === 1 ? '' : 's') . ' online';

        return '<div class="strat-whos-online" style="padding:0.5rem 1rem; font-size:0.85rem;">'
            . '<a href="/online" style="text-decoration:none; color:inherit;">' . e($summary) . '</a>'
            . '</div>';
    }

    public function cardTitle(): string
    {
        return 'Online Users';
    }

    public function cardIcon(): string
    {
        return "\u{1F7E2}";
    }

    public function cardAccent(): string
    {
        return 'green';
    }

    public function viewAllUrl(): ?string
    {
        return '/online';
    }
}
