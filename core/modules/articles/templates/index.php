<?php
/**
 * One card per contributing author (their latest published article),
 * not a flat article list — Contribution Cards Part 3, "Rule A". Each
 * card links to the author's Wall, not the article's own page.
 *
 * @var array<int, array{title: string, url: string, timeAgo: string, thumbnailUrl: ?string, excerpt: ?string, creator: array{username: string, avatarUrl: ?string}}> $cards
 */
?>
<h1>Articles</h1>

<?php if ($cards === []): ?>
    <p>No articles yet.</p>
<?php else: ?>
    <div class="strat-card-grid">
        <?php foreach ($cards as $item): ?>
            <?php include sharedPartial('article-card.php'); ?>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
