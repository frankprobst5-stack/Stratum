<?php
/**
 * One card per contributing user (their latest submitted link), not a
 * flat per-category list — Contribution Cards Part 3, "Rule A". Each
 * card links to the contributor's Wall — visiting the link itself
 * (via the existing click-tracked /links/{id}/visit redirect) happens
 * from there, not from this aggregator page directly.
 *
 * @var array<int, array{title: string, url: string, date: string, timeAgo: string, thumbnailUrl: null, statusLabel: null, creator: array{username: string, avatarUrl: ?string}}> $cards
 * @var bool $canSubmit
 */
?>
<h1>Link Directory</h1>

<?php if ($canSubmit): ?>
    <p><a href="<?= e(route('/links/submit')) ?>">+ Submit a link</a></p>
<?php endif; ?>

<?php if ($cards === []): ?>
    <p style="color:var(--strat-muted-text);">No links yet.</p>
<?php else: ?>
    <div class="strat-list">
        <?php foreach ($cards as $item): ?>
            <?php include sharedPartial('generic-row-card.php'); ?>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
