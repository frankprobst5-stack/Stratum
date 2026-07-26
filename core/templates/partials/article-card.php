<?php
/**
 * Vertical text-focused card — used for Articles today, and Blogs once
 * that module exists (Part 3), since both are "title + excerpt + date"
 * content with no meaningful thumbnail requirement.
 *
 * @var array{title: string, url: ?string, statusLabel: ?string, excerpt?: ?string} $item
 */
?>
<div class="strat-media-card">
    <?php if ($item['url'] !== null): ?>
        <a href="<?= e(route($item['url'])) ?>" style="color:inherit; text-decoration:none;">
    <?php endif; ?>
    <div class="strat-media-card-body">
        <span class="strat-media-card-title"><?= e($item['title']) ?></span>
        <?php if (!empty($item['statusLabel'])): ?>
            <span class="strat-pill" data-tone="neutral"><?= e($item['statusLabel']) ?></span>
        <?php endif; ?>
        <?php if (!empty($item['excerpt'])): ?>
            <div class="strat-media-card-excerpt"><?= e($item['excerpt']) ?></div>
        <?php endif; ?>
    </div>
    <?php if ($item['url'] !== null): ?>
        </a>
    <?php endif; ?>
    <?php include __DIR__ . '/card-footer.php'; ?>
</div>
