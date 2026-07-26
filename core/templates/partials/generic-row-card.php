<?php
/**
 * Slice 1's original row style — kept as-is for Downloads/Links, the two
 * types the spec doesn't call out a distinct visual for. Now with the
 * universal creator footer added.
 *
 * @var array{title: string, url: ?string, date: string, thumbnailUrl: ?string, statusLabel: ?string} $item
 */
?>
<div class="strat-list-row">
    <?php if (!empty($item['thumbnailUrl'])): ?>
        <img src="<?= e($item['thumbnailUrl']) ?>" alt="" style="width:40px;height:40px;object-fit:cover;border-radius:4px;flex-shrink:0;">
    <?php else: ?>
        <div class="strat-list-row-icon" aria-hidden="true">&#128196;</div>
    <?php endif; ?>
    <div class="strat-list-row-main">
        <div class="strat-list-row-title">
            <?php if ($item['url'] !== null): ?>
                <a href="<?= e(route($item['url'])) ?>"><?= e($item['title']) ?></a>
            <?php else: ?>
                <?= e($item['title']) ?>
            <?php endif; ?>
            <?php if (!empty($item['statusLabel'])): ?>
                <span class="strat-pill" data-tone="neutral"><?= e($item['statusLabel']) ?></span>
            <?php endif; ?>
        </div>
        <div class="strat-list-row-meta"><?= e($item['date']) ?></div>
    </div>
</div>
<?php include __DIR__ . '/card-footer.php'; ?>
