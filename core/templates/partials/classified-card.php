<?php
/**
 * @var array{title: string, url: ?string, thumbnailUrl: ?string, statusLabel: ?string, priceLabel?: ?string, location?: ?string} $item
 */
?>
<div class="strat-media-card">
    <?php if ($item['url'] !== null): ?>
        <a href="<?= e(route($item['url'])) ?>" style="color:inherit; text-decoration:none;">
    <?php endif; ?>
    <div class="strat-classified-card-thumb">
        <?php if (!empty($item['thumbnailUrl'])): ?>
            <img src="<?= e($item['thumbnailUrl']) ?>" alt="">
        <?php endif; ?>
        <?php if (!empty($item['priceLabel'])): ?>
            <span class="strat-price-badge"><?= e($item['priceLabel']) ?></span>
        <?php endif; ?>
    </div>
    <div class="strat-media-card-body">
        <span class="strat-media-card-title"><?= e($item['title']) ?></span>
        <?php if (!empty($item['statusLabel'])): ?>
            <span class="strat-pill" data-tone="neutral"><?= e($item['statusLabel']) ?></span>
        <?php endif; ?>
        <?php if (!empty($item['location'])): ?>
            <div style="font-size:0.8rem; color:var(--strat-muted-text);">&#128205; <?= e($item['location']) ?></div>
        <?php endif; ?>
    </div>
    <?php if ($item['url'] !== null): ?>
        </a>
    <?php endif; ?>
    <?php include __DIR__ . '/card-footer.php'; ?>
</div>
