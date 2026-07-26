<?php
/**
 * @var array{title: string, url: ?string, thumbnailUrl: ?string} $item
 */
?>
<div class="strat-media-card">
    <?php if ($item['url'] !== null): ?>
        <a href="<?= e(route($item['url'])) ?>" style="color:inherit; text-decoration:none;">
    <?php endif; ?>
    <div class="strat-video-card-thumb">
        <?php if (!empty($item['thumbnailUrl'])): ?>
            <img src="<?= e($item['thumbnailUrl']) ?>" alt="">
        <?php endif; ?>
        <span class="strat-video-card-play" aria-hidden="true">&#9658;</span>
    </div>
    <div class="strat-media-card-body">
        <span class="strat-media-card-title"><?= e($item['title']) ?></span>
    </div>
    <?php if ($item['url'] !== null): ?>
        </a>
    <?php endif; ?>
    <?php include __DIR__ . '/card-footer.php'; ?>
</div>
