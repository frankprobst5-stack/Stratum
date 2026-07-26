<?php
/**
 * Square tile, reusing the existing .strat-photo-tile component
 * (gallery's own native listing pages) rather than .strat-media-card —
 * deliberately not true Pinterest masonry (see docs/roadmap.md's
 * Contribution Cards entry), a uniform square grid instead.
 *
 * @var array{title: string, url: ?string, thumbnailUrl: ?string} $item
 */
?>
<div>
    <?php if ($item['url'] !== null): ?>
        <a class="strat-photo-tile" href="<?= e(route($item['url'])) ?>">
    <?php else: ?>
        <div class="strat-photo-tile">
    <?php endif; ?>
        <?php if (!empty($item['thumbnailUrl'])): ?>
            <img src="<?= e($item['thumbnailUrl']) ?>" alt="">
        <?php endif; ?>
        <div class="strat-photo-tile-caption"><strong><?= e($item['title']) ?></strong></div>
    <?php if ($item['url'] !== null): ?>
        </a>
    <?php else: ?>
        </div>
    <?php endif; ?>
    <?php include __DIR__ . '/card-footer.php'; ?>
</div>
