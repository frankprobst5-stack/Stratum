<?php
/**
 * One card per contributing user (their latest upload), not a flat
 * per-category list — Contribution Cards Part 3, "Rule A". Each card
 * links to the contributor's Wall, not the video's own show page.
 *
 * @var array<int, array{title: string, url: string, timeAgo: string, thumbnailUrl: ?string, creator: array{username: string, avatarUrl: ?string}}> $cards
 * @var bool $canUpload
 */
?>
<h1>Videos</h1>

<p>
    <?php if ($canUpload): ?><a href="<?= e(route('/videos/create')) ?>">Add a video</a> &middot; <?php endif; ?>
    <a href="<?= e(route('/videos/playlists')) ?>">Playlists</a>
</p>

<?php if ($cards !== []): ?>
    <div class="strat-card-grid">
        <?php foreach ($cards as $item): ?>
            <?php include sharedPartial('video-card.php'); ?>
        <?php endforeach; ?>
    </div>
<?php else: ?>
    <p style="color:var(--strat-muted-text);">No videos yet.</p>
<?php endif; ?>
