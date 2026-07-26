<?php
/**
 * Universal contribution-card footer — creator avatar, username (linking
 * to their wall), relative time. Included as the last child inside each
 * per-type card's own wrapping .strat-media-card/.strat-list-row div, so
 * $item (with its 'creator'/'timeAgo' keys, already pre-formatted by
 * ContributionAggregator) is already in scope from the parent loop.
 *
 * @var array{creator: array{username: string, avatarUrl: ?string}, timeAgo: string} $item
 */
?>
<div class="strat-card-footer">
    <?php if (!empty($item['creator']['avatarUrl'])): ?>
        <img class="strat-card-footer-avatar" src="<?= e($item['creator']['avatarUrl']) ?>" alt="">
    <?php else: ?>
        <span class="strat-avatar"><?= e(strtoupper(substr($item['creator']['username'], 0, 2))) ?></span>
    <?php endif; ?>
    <a class="strat-card-footer-username" href="<?= e(route('/members/' . $item['creator']['username'])) ?>"><?= e($item['creator']['username']) ?></a>
    <span>&middot; <?= e($item['timeAgo']) ?></span>
</div>
