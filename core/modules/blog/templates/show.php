<?php
/**
 * @var array<string, mixed> $post
 * @var string $authorName
 * @var string $renderedBody
 */
?>
<p><a href="<?= e(route('/blogs')) ?>">&larr; Blogs</a></p>

<h1><?= e($post['title']) ?></h1>
<p style="color:var(--strat-muted-text); font-size:0.9rem;">
    by <a href="<?= e(route('/members/' . $authorName)) ?>"><?= e($authorName) ?></a> &middot; <?= e($post['created_at']) ?>
</p>

<div><?= raw($renderedBody) ?></div>
