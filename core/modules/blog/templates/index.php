<?php
/**
 * One card per contributing user (their latest post), not a flat post
 * list — Contribution Cards Part 3, "Rule A". Each card links to the
 * author's Wall, not the post's own page. Reuses the article-card
 * partial (Part 2) — a blog post is the same "title + excerpt + date"
 * shape an article is.
 *
 * @var array<int, array{title: string, url: string, timeAgo: string, thumbnailUrl: null, excerpt: string, creator: array{username: string, avatarUrl: ?string}}> $cards
 * @var bool $canPost
 */
?>
<h1>Blogs</h1>

<?php if ($canPost): ?>
    <p><a href="<?= e(route('/blogs/create')) ?>">Write a blog post</a></p>
<?php endif; ?>

<?php if ($cards === []): ?>
    <p style="color:var(--strat-muted-text);">No blogs yet.</p>
<?php else: ?>
    <div class="strat-card-grid">
        <?php foreach ($cards as $item): ?>
            <?php include sharedPartial('article-card.php'); ?>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
