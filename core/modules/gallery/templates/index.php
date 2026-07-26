<?php
/**
 * One card per contributing user (their latest album), not a flat album
 * list — Contribution Cards Part 3, "Rule A". Each card links to the
 * contributor's Wall, not the album's own page.
 *
 * @var array<int, array{title: string, url: string, timeAgo: string, thumbnailUrl: string, creator: array{username: string, avatarUrl: ?string}}> $cards
 * @var bool $canUpload
 */
?>
<h1>Gallery</h1>

<?php if ($canUpload): ?>
    <p><a href="<?= e(route('/gallery/create')) ?>">Create an album</a></p>
<?php endif; ?>

<?php if ($cards === []): ?>
    <p class="strat-muted">No albums yet.</p>
<?php else: ?>
    <div class="strat-photo-grid">
        <?php foreach ($cards as $item): ?>
            <?php include sharedPartial('gallery-card.php'); ?>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
