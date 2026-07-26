<?php
/**
 * @var array<int, array{id: int, name: string, slug: string}> $categories
 * @var string $csrfToken
 */
?>
<h1>Write an article</h1>
<p style="color:var(--strat-muted-text);">Submitted articles are reviewed by an admin before they go live.</p>

<form method="post" action="<?= e(route('/articles/create')) ?>" enctype="multipart/form-data">
    <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">

    <p>
        <label for="title">Title</label><br>
        <input type="text" id="title" name="title" required style="width:100%; max-width:500px;">
    </p>

    <p>
        <label for="category_id">Category</label><br>
        <select id="category_id" name="category_id">
            <option value="">— none —</option>
            <?php foreach ($categories as $category): ?>
                <option value="<?= (int) $category['id'] ?>"><?= e($category['name']) ?></option>
            <?php endforeach; ?>
        </select>
    </p>

    <p>
        <label for="excerpt">Excerpt</label><br>
        <input type="text" id="excerpt" name="excerpt" style="width:100%; max-width:500px;">
    </p>

    <p>
        <label for="featured_image">Featured image (optional)</label><br>
        <input type="file" id="featured_image" name="featured_image" accept="image/jpeg,image/png,image/gif,image/webp">
    </p>

    <p>
        <label for="body">Body</label><br>
        <textarea id="body" name="body" rows="10" cols="60" required data-bbcode-toolbar></textarea><br>
        <small style="color:var(--strat-muted-text);">Supports [b] [i] [u] [url] [quote] [code]</small>
    </p>

    <button type="submit">Submit for review</button>
</form>
