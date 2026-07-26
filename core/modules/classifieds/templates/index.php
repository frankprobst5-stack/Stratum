<?php
/**
 * Marketplace grid — Contribution Cards Part 3, "Rule B": every active
 * listing shows individually (not one card per seller), still grouped
 * by category. Each card uses the classified-card partial (price badge
 * + location) built in Part 2.
 *
 * @var array<int, array{name: string, cards: array<int, array<string, mixed>>}> $categories
 * @var bool $canPost
 */
?>
<h1>Classifieds</h1>

<?php if ($canPost): ?>
    <p><a href="<?= e(route('/classifieds/create')) ?>">Post a listing</a></p>
<?php endif; ?>

<?php foreach ($categories as $category): ?>
    <h2><?= e($category['name']) ?></h2>
    <?php if ($category['cards'] === []): ?>
        <p style="color:var(--strat-muted-text);">No listings yet.</p>
    <?php else: ?>
        <div class="strat-card-grid">
            <?php foreach ($category['cards'] as $item): ?>
                <?php include sharedPartial('classified-card.php'); ?>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
<?php endforeach; ?>
<?php if ($categories === []): ?>
    <p style="color:var(--strat-muted-text);">No categories yet.</p>
<?php endif; ?>
