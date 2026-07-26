<?php
/**
 * One card per contributing user (their latest file), not a flat
 * per-category list — Contribution Cards Part 3, "Rule A". Each card
 * links to the contributor's Wall, not the file's own show page.
 *
 * @var array<int, array{title: string, url: string, date: string, timeAgo: string, thumbnailUrl: ?string, statusLabel: ?string, creator: array{username: string, avatarUrl: ?string}}> $cards
 * @var bool $canUpload
 */
?>
<h1>Downloads</h1>

<?php if ($canUpload): ?>
    <p><a href="<?= e(route('/downloads/create')) ?>">Upload a file</a></p>
<?php endif; ?>

<?php if ($cards === []): ?>
    <p class="strat-muted">No files yet.</p>
<?php else: ?>
    <div class="strat-list">
        <?php foreach ($cards as $item): ?>
            <?php include sharedPartial('generic-row-card.php'); ?>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
