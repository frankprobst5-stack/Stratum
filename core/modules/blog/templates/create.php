<?php
/**
 * @var string $csrfToken
 */
?>
<h1>Write a blog post</h1>

<form method="post" action="<?= e(route('/blogs/create')) ?>">
    <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">

    <p>
        <label for="title">Title</label><br>
        <input type="text" id="title" name="title" required style="width:100%; max-width:500px;">
    </p>

    <p>
        <label for="body">Body</label><br>
        <textarea id="body" name="body" rows="10" cols="60" required data-bbcode-toolbar></textarea><br>
        <small style="color:var(--strat-muted-text);">Supports [b] [i] [u] [url] [quote] [code]</small>
    </p>

    <button type="submit">Publish</button>
</form>
