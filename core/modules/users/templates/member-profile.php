<?php
/**
 * @var array<string, mixed> $member
 * @var ?string $rankName
 * @var array<int, array<string, mixed>> $badges each with 'name', 'icon_url', 'awarded_at'
 * @var int $friendCount
 * @var int $followerCount
 * @var int $followingCount
 * @var bool $isLoggedIn
 * @var 'self'|'friends'|'request_sent'|'request_received'|'none' $relationship
 * @var bool $isFollowing
 * @var string $csrfToken
 * @var array<string, array<int, array{title: string, url: ?string, date: string, thumbnailUrl: ?string, statusLabel: ?string}>> $contributions
 *     keyed by module, published-only (this is the public wall) — see ContributionAggregator
 * @var string $activeType 'all' or one of MemberProfileController::VALID_TAB_TYPES — which Wall tab is selected
 */
?>
<?php if (!empty($member['banner_url'])): ?>
    <div style="width:100%; max-height:180px; overflow:hidden; border-radius:8px; margin-bottom:0.75rem;">
        <img src="<?= e($member['banner_url']) ?>" alt="" style="width:100%; display:block;">
    </div>
<?php endif; ?>

<div style="display:flex; align-items:center; gap:1rem;">
    <?php if (!empty($member['avatar_url'])): ?>
        <img src="<?= e($member['avatar_url']) ?>" alt="" style="width:64px; height:64px; border-radius:50%; object-fit:cover;">
    <?php else: ?>
        <span class="strat-avatar" style="width:64px; height:64px; font-size:1.3rem;"><?= e(strtoupper(substr((string) $member['username'], 0, 2))) ?></span>
    <?php endif; ?>
    <div>
        <h1 style="margin:0;"><?= e($member['username']) ?></h1>
        <?php if ($rankName !== null): ?>
            <p style="margin:0.3rem 0 0;">
                <span class="strat-pill" data-tone="success"><?= e($rankName) ?></span>
                <span style="color:var(--strat-muted-text); font-size:0.85rem;"> &middot; <?= (int) ($member['points'] ?? 0) ?> points</span>
            </p>
        <?php endif; ?>
    </div>
</div>

<?php if ($badges !== []): ?>
    <div style="margin:0.5rem 0; display:flex; gap:0.75rem; flex-wrap:wrap;">
        <?php foreach ($badges as $badge): ?>
            <span title="<?= e($badge['name']) ?><?= !empty($badge['description']) ? ' — ' . e($badge['description']) : '' ?>" style="display:inline-flex; align-items:center; gap:0.3rem; background:var(--strat-card-bg); border-radius:12px; padding:0.2rem 0.6rem; font-size:0.85rem;">
                <?php if (!empty($badge['icon_url'])): ?>
                    <img src="<?= e($badge['icon_url']) ?>" alt="" style="width:16px; height:16px;">
                <?php endif; ?>
                <?= e($badge['name']) ?>
            </span>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<p style="color:var(--strat-muted-text); font-size:0.9rem;">
    <?= (int) $friendCount ?> friend<?= $friendCount === 1 ? '' : 's' ?>
    &middot; <?= (int) $followerCount ?> follower<?= $followerCount === 1 ? '' : 's' ?>
    &middot; following <?= (int) $followingCount ?>
    &middot; joined <?= e($member['created_at']) ?>
</p>

<?php if (!empty($member['about_me'])): ?>
    <div style="white-space:pre-wrap; margin:0.75rem 0;"><?= e($member['about_me']) ?></div>
<?php endif; ?>

<?php if ($relationship !== 'self'): ?>
    <div style="margin:0.75rem 0; display:flex; gap:0.5rem;">
        <?php if ($relationship === 'friends'): ?>
            <form method="post" action="<?= e(route('/members/' . $member['username'] . '/friend/remove')) ?>">
                <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
                <button type="submit">&#10003; Friends — Remove</button>
            </form>
        <?php elseif ($relationship === 'request_sent'): ?>
            <em style="color:var(--strat-muted-text);">Friend request sent</em>
        <?php elseif ($relationship === 'request_received'): ?>
            <form method="post" action="<?= e(route('/members/' . $member['username'] . '/friend/accept')) ?>" style="display:inline;">
                <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
                <button type="submit">Accept friend request</button>
            </form>
            <form method="post" action="<?= e(route('/members/' . $member['username'] . '/friend/decline')) ?>" style="display:inline;">
                <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
                <button type="submit">Decline</button>
            </form>
        <?php elseif ($isLoggedIn): ?>
            <form method="post" action="<?= e(route('/members/' . $member['username'] . '/friend/request')) ?>">
                <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
                <button type="submit">+ Add friend</button>
            </form>
        <?php endif; ?>

        <?php if ($isLoggedIn): ?>
            <form method="post" action="<?= e(route('/members/' . $member['username'] . '/follow')) ?>">
                <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
                <button type="submit"><?= $isFollowing ? 'Unfollow' : '+ Follow' ?></button>
            </form>
        <?php endif; ?>
    </div>
<?php endif; ?>

<?php if (!$isLoggedIn && $relationship !== 'self'): ?>
    <p><a href="<?= e(route('/login')) ?>">Log in</a> to add as a friend or follow.</p>
<?php endif; ?>

<?php
$moduleLabels = [
    'video' => 'Videos', 'classifieds' => 'Classifieds', 'downloads' => 'Downloads',
    'articles' => 'Articles', 'links' => 'Links', 'gallery' => 'Gallery', 'blog' => 'Blogs',
];
/** Per-type card partial + its wrapping grid/list class — see docs/roadmap.md's Contribution Cards Part 2 entry. */
$cardTypes = [
    'video' => ['video-card.php', 'strat-card-grid'],
    'classifieds' => ['classified-card.php', 'strat-card-grid'],
    'articles' => ['article-card.php', 'strat-card-grid'],
    'gallery' => ['gallery-card.php', 'strat-photo-grid'],
    'downloads' => ['generic-row-card.php', 'strat-list'],
    'links' => ['generic-row-card.php', 'strat-list'],
    'blog' => ['article-card.php', 'strat-card-grid'],
];
/**
 * The tab bar's label order/wording follows the spec exactly ("Photos"
 * for gallery, not "Gallery") — 'links' isn't in the spec's own tab
 * list, added anyway rather than leaving one real content type with no
 * way to filter to it. 'blog' is now a real, populated section
 * (Contribution Cards Part 3c) — this tab used to always be empty.
 */
$tabs = [
    'all' => 'All', 'video' => 'Videos', 'gallery' => 'Photos', 'classifieds' => 'Classifieds',
    'articles' => 'Articles', 'downloads' => 'Downloads', 'links' => 'Links', 'blog' => 'Blogs',
];
$visibleContributions = $activeType === 'all' ? $contributions : array_intersect_key($contributions, [$activeType => true]);
?>
<div style="display:flex; gap:0.4rem; flex-wrap:wrap; margin:1rem 0; border-bottom:1px solid var(--strat-card-border); padding-bottom:0.5rem;">
    <?php foreach ($tabs as $type => $label): ?>
        <a href="<?= e(route('/members/' . $member['username']) . ($type === 'all' ? '' : '?type=' . $type)) ?>"
           class="strat-pill" data-tone="<?= $activeType === $type ? 'success' : 'neutral' ?>"
           style="text-decoration:none;"><?= e($label) ?></a>
    <?php endforeach; ?>
</div>

<?php if ($visibleContributions !== []): ?>
    <?php foreach ($visibleContributions as $module => $rows): ?>
        <?php [$cardPartial, $wrapperClass] = $cardTypes[$module] ?? ['generic-row-card.php', 'strat-list']; ?>
        <h3><?= e($moduleLabels[$module] ?? $module) ?></h3>
        <div class="<?= e($wrapperClass) ?>">
            <?php foreach ($rows as $item): ?>
                <?php include sharedPartial($cardPartial); ?>
            <?php endforeach; ?>
        </div>
    <?php endforeach; ?>
<?php else: ?>
    <p class="strat-muted">Nothing here yet.</p>
<?php endif; ?>
