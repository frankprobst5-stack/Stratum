<?php
/**
 * @var array<string, mixed> $user
 * @var ?string $rankName
 * @var array<int, array<string, mixed>> $badges each with 'name', 'icon_url', 'awarded_at'
 * @var string $csrfToken
 * @var bool $saved
 * @var ?string $deleteError
 * @var bool $avatarError
 * @var array<int, array<string, mixed>> $apiTokens newest first, active and revoked
 * @var ?string $newToken the raw value of a just-created token — shown exactly once
 * @var array<string, array{categories?: array<int, array{id: int, name: string, slug: string}>}|null> $quickAdd
 *     keyed by module ('video', 'classifieds', 'downloads', 'links', 'gallery', 'articles'); null when that
 *     module is disabled or (articles only) the user lacks the capability — the section is skipped entirely
 * @var array<string, array<int, array{title: string, url: ?string, date: string, thumbnailUrl: ?string, statusLabel: ?string}>> $contributions
 *     keyed by module, drafts included (this is the private view) — see ContributionAggregator
 */
?>
<h1>My Profile</h1>

<?php if ($saved): ?>
    <p style="color:#0a7d2c;">Saved.</p>
<?php endif; ?>

<?php if ($deleteError !== null): ?>
    <p style="color:#b00020;"><?= e($deleteError) ?></p>
<?php endif; ?>

<?php if ($avatarError): ?>
    <p style="color:#b00020;">Couldn't use that image — must be a JPEG, PNG, or WebP under 3MB.</p>
<?php endif; ?>

<?php if (!empty($user['banner_url'])): ?>
    <div style="width:100%; max-height:180px; overflow:hidden; border-radius:8px; margin-bottom:0.75rem;">
        <img src="<?= e($user['banner_url']) ?>" alt="" style="width:100%; display:block;">
    </div>
<?php endif; ?>

<p><strong>Username:</strong> <?= e($user['username']) ?><br>
   <strong>Email:</strong> <?= e($user['email']) ?>
</p>

<p>
    <label>Avatar</label><br>
    <div style="display:flex; align-items:center; gap:1rem; margin-top:0.35rem;">
        <?php if (!empty($user['avatar_url'])): ?>
            <img src="<?= e($user['avatar_url']) ?>" alt="" style="width:64px; height:64px; border-radius:50%; object-fit:cover;">
        <?php else: ?>
            <span class="strat-avatar" style="width:64px; height:64px; font-size:1.3rem;"><?= e(strtoupper(substr((string) $user['username'], 0, 2))) ?></span>
        <?php endif; ?>
        <div>
            <form method="post" action="<?= e(route('/profile/avatar')) ?>" enctype="multipart/form-data" style="display:inline;">
                <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
                <input type="file" name="avatar" accept="image/jpeg,image/png,image/webp" required>
                <button type="submit">Upload</button>
            </form>
            <?php if (!empty($user['avatar_url'])): ?>
                <form method="post" action="<?= e(route('/profile/avatar/remove')) ?>" style="display:inline;" onsubmit="return confirm('Remove your avatar?');">
                    <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
                    <button type="submit">Remove</button>
                </form>
            <?php endif; ?>
            <br><small style="color:var(--strat-muted-text);">JPEG, PNG, or WebP, up to 3MB.</small>
        </div>
    </div>
</p>

<?php if ($rankName !== null): ?>
    <p>
        <span class="strat-pill" data-tone="success"><?= e($rankName) ?></span>
        <span style="color:var(--strat-muted-text); font-size:0.85rem;"> &middot; <?= (int) ($user['points'] ?? 0) ?> points</span>
    </p>
<?php endif; ?>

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

<p><a href="<?= e(route('/members/' . $user['username'])) ?>">View My Wall</a> &middot; <a href="<?= e(route('/friends')) ?>">Friends</a> &middot; <a href="<?= e(route('/bookmarks')) ?>">Bookmarks</a></p>

<h2>Quick add</h2>

<?php if ($quickAdd['video'] !== null): ?>
    <details>
        <summary style="cursor:pointer;">+ Add video</summary>
        <form method="post" action="<?= e(route('/videos/create')) ?>" enctype="multipart/form-data" style="margin-top:0.5rem;">
            <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
            <p>
                <label>Category</label><br>
                <select name="category_id" required>
                    <?php foreach ($quickAdd['video']['categories'] as $category): ?>
                        <option value="<?= (int) $category['id'] ?>"><?= e($category['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </p>
            <p><label>Title</label><br><input type="text" name="title" required></p>
            <p><label>Description</label><br><textarea name="description" rows="2" cols="50"></textarea></p>
            <p><label>YouTube or Vimeo URL</label><br><input type="text" name="url" placeholder="https://www.youtube.com/watch?v=..."></p>
            <p style="text-align:center; color:var(--strat-muted-text);">— or —</p>
            <p><label>Upload a video file</label><br><input type="file" name="file">
                <br><small style="color:var(--strat-muted-text);">Max 50MB. Allowed types: MP4, WebM.</small></p>
            <button type="submit">Add video</button>
        </form>
    </details>
<?php endif; ?>

<?php if ($quickAdd['classifieds'] !== null): ?>
    <details>
        <summary style="cursor:pointer;">+ Add classified</summary>
        <form method="post" action="<?= e(route('/classifieds/create')) ?>" enctype="multipart/form-data" style="margin-top:0.5rem;">
            <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
            <p>
                <label>Category</label><br>
                <select name="category_id" required>
                    <?php foreach ($quickAdd['classifieds']['categories'] as $category): ?>
                        <option value="<?= (int) $category['id'] ?>"><?= e($category['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </p>
            <p><label>Title</label><br><input type="text" name="title" required></p>
            <p><label>Description</label><br><textarea name="description" rows="2" cols="50"></textarea></p>
            <p><label>Price (leave blank for "contact for price"/free)</label><br><input type="text" name="price" placeholder="25.00"></p>
            <p><label>Location (optional)</label><br><input type="text" name="location" placeholder="Springfield, IL"></p>
            <p><label>Photo (optional)</label><br><input type="file" name="photo">
                <br><small style="color:var(--strat-muted-text);">Max 10MB. Allowed types: JPEG, PNG, GIF, WebP.</small></p>
            <button type="submit">Post listing</button>
        </form>
    </details>
<?php endif; ?>

<?php if ($quickAdd['downloads'] !== null): ?>
    <details>
        <summary style="cursor:pointer;">+ Add download</summary>
        <form method="post" action="<?= e(route('/downloads/create')) ?>" enctype="multipart/form-data" style="margin-top:0.5rem;">
            <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
            <p>
                <label>Category</label><br>
                <select name="category_id" required>
                    <?php foreach ($quickAdd['downloads']['categories'] as $category): ?>
                        <option value="<?= (int) $category['id'] ?>"><?= e($category['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </p>
            <p><label>Title</label><br><input type="text" name="title" required></p>
            <p><label>Description</label><br><textarea name="description" rows="2" cols="50"></textarea></p>
            <p><label>File</label><br><input type="file" name="file" required>
                <br><small style="color:var(--strat-muted-text);">Max 10MB. Allowed types: images, PDF, plain text, zip.</small></p>
            <p><label>Preview image (optional)</label><br><input type="file" name="preview_image" accept="image/jpeg,image/png,image/gif,image/webp"></p>
            <button type="submit">Upload</button>
        </form>
    </details>
<?php endif; ?>

<?php if ($quickAdd['links'] !== null): ?>
    <details>
        <summary style="cursor:pointer;">+ Add link</summary>
        <form method="post" action="<?= e(route('/links/submit')) ?>" style="margin-top:0.5rem;">
            <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
            <p>
                <label>Category</label><br>
                <select name="category_id" required>
                    <?php foreach ($quickAdd['links']['categories'] as $category): ?>
                        <option value="<?= (int) $category['id'] ?>"><?= e($category['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </p>
            <p><label>Title</label><br><input type="text" name="title" required></p>
            <p><label>URL</label><br><input type="url" name="url" required placeholder="https://example.org"></p>
            <p><label>Description (optional)</label><br><textarea name="description" rows="2" cols="50"></textarea></p>
            <button type="submit">Submit link</button>
        </form>
    </details>
<?php endif; ?>

<?php if ($quickAdd['gallery'] !== null): ?>
    <details>
        <summary style="cursor:pointer;">+ Add image</summary>
        <form method="post" action="<?= e(route('/gallery/create')) ?>" enctype="multipart/form-data" style="margin-top:0.5rem;">
            <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
            <p><label>Album title</label><br><input type="text" name="title" required></p>
            <p><label>Description</label><br><textarea name="description" rows="2" cols="50"></textarea></p>
            <p><label>Photos</label><br><input type="file" name="photos[]" multiple required>
                <br><small style="color:var(--strat-muted-text);">Max 10MB each. Allowed types: JPEG, PNG, GIF, WebP.</small></p>
            <button type="submit">Create album</button>
        </form>
    </details>
<?php endif; ?>

<?php if ($quickAdd['articles'] !== null): ?>
    <details>
        <summary style="cursor:pointer;">+ Add article</summary>
        <p style="color:var(--strat-muted-text); font-size:0.85rem; margin-top:0.4rem;">Submitted articles are reviewed by an admin before they go live.</p>
        <form method="post" action="<?= e(route('/articles/create')) ?>" enctype="multipart/form-data">
            <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
            <p>
                <label>Category</label><br>
                <select name="category_id">
                    <option value="">— none —</option>
                    <?php foreach ($quickAdd['articles']['categories'] as $category): ?>
                        <option value="<?= (int) $category['id'] ?>"><?= e($category['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </p>
            <p><label>Title</label><br><input type="text" name="title" required></p>
            <p><label>Excerpt</label><br><input type="text" name="excerpt"></p>
            <p><label>Featured image (optional)</label><br><input type="file" name="featured_image" accept="image/jpeg,image/png,image/gif,image/webp"></p>
            <p><label>Body</label><br><textarea name="body" rows="6" cols="50" required data-bbcode-toolbar></textarea></p>
            <button type="submit">Submit for review</button>
        </form>
    </details>
<?php endif; ?>

<?php if ($quickAdd['blog'] !== null): ?>
    <details>
        <summary style="cursor:pointer;">+ Write a Blog Post</summary>
        <form method="post" action="<?= e(route('/blogs/create')) ?>" style="margin-top:0.5rem;">
            <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
            <p><label>Title</label><br><input type="text" name="title" required></p>
            <p><label>Body</label><br><textarea name="body" rows="6" cols="50" required data-bbcode-toolbar></textarea></p>
            <button type="submit">Publish</button>
        </form>
    </details>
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
?>
<?php if ($contributions !== []): ?>
    <h2>My Contributions</h2>
    <?php foreach ($contributions as $module => $rows): ?>
        <?php [$cardPartial, $wrapperClass] = $cardTypes[$module] ?? ['generic-row-card.php', 'strat-list']; ?>
        <h3><?= e($moduleLabels[$module] ?? $module) ?></h3>
        <div class="<?= e($wrapperClass) ?>">
            <?php foreach ($rows as $item): ?>
                <?php include sharedPartial($cardPartial); ?>
            <?php endforeach; ?>
        </div>
    <?php endforeach; ?>
<?php endif; ?>

<hr>

<form method="post" action="<?= e(route('/profile')) ?>">
    <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">

    <p>
        <label for="about_me">About me</label><br>
        <textarea id="about_me" name="about_me" rows="4" cols="50"><?= e($user['about_me'] ?? '') ?></textarea>
    </p>

    <p>
        <label for="banner_url">Profile banner image URL</label><br>
        <input type="text" id="banner_url" name="banner_url" value="<?= e($user['banner_url'] ?? '') ?>" style="width:100%;max-width:400px;">
        <br><small style="color:var(--strat-muted-text);">A wide header image shown at the top of your profile — distinct from your avatar.</small>
    </p>

    <p>
        <label for="signature">Forum signature</label><br>
        <textarea id="signature" name="signature" rows="2" cols="50" maxlength="500"><?= e($user['signature'] ?? '') ?></textarea><br>
        <small style="color:var(--strat-muted-text);">Shown under your forum posts. Supports [b] [i] [u] [url] [quote] [code]</small>
    </p>

    <button type="submit">Save</button>
</form>

<hr>

<h2>Your data</h2>
<p><a href="<?= e(route('/profile/export')) ?>">Download a copy of your data</a> — your account fields plus a list of content you've created.</p>

<hr>

<h2>API tokens</h2>
<p class="strat-muted">Personal access tokens for scripts and integrations — see <a href="<?= e(route('/api-docs')) ?>">API documentation</a>.</p>

<?php if ($newToken !== null): ?>
    <div class="strat-inline-box" style="border-color:var(--strat-color-green);">
        <strong>Your new token — copy it now, it won't be shown again:</strong>
        <p class="strat-inline-box-body" style="font-family:monospace; word-break:break-all; user-select:all;"><?= e($newToken) ?></p>
    </div>
<?php endif; ?>

<?php if ($apiTokens !== []): ?>
    <div class="strat-list">
        <?php foreach ($apiTokens as $token): ?>
            <div class="strat-list-row">
                <div class="strat-list-row-main">
                    <div class="strat-list-row-title">
                        <?= e($token['name']) ?>
                        <?php if ($token['revoked_at'] !== null): ?>
                            <span class="strat-pill" data-tone="neutral">Revoked</span>
                        <?php endif; ?>
                    </div>
                    <div class="strat-list-row-meta">
                        created <?= e($token['created_at']) ?>
                        <?php if ($token['last_used_at'] !== null): ?>
                            &middot; last used <?= e($token['last_used_at']) ?>
                        <?php else: ?>
                            &middot; never used
                        <?php endif; ?>
                    </div>
                </div>
                <?php if ($token['revoked_at'] === null): ?>
                    <form method="post" action="<?= e(route('/profile/api-tokens/' . $token['id'] . '/revoke')) ?>" onsubmit="return confirm('Revoke this token? Anything using it will stop working immediately.');">
                        <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
                        <button type="submit">Revoke</button>
                    </form>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<form method="post" action="<?= e(route('/profile/api-tokens')) ?>" style="max-width:28rem;">
    <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
    <p>
        <label for="token_name">New token name</label><br>
        <input type="text" id="token_name" name="name" required placeholder="e.g. Zapier, my script" style="width:100%;">
    </p>
    <button type="submit">Create token</button>
</form>

<details>
    <summary style="cursor:pointer; color:#b00020;">Delete my account</summary>
    <p style="color:var(--strat-muted-text); font-size:0.9rem; max-width:500px;">
        This deactivates your account — you'll be logged out and unable to log back in.
        Content you've posted stays as-is, it isn't deleted with your account.
    </p>
    <form method="post" action="<?= e(route('/profile/delete')) ?>" onsubmit="return confirm('Are you sure you want to delete your account? This cannot be undone by you.');">
        <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
        <p>
            <label for="delete_password">Confirm your password</label><br>
            <input type="password" id="delete_password" name="password" required>
        </p>
        <button type="submit">Delete my account</button>
    </form>
</details>
