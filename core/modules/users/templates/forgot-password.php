<?php
/**
 * @var bool $sent
 * @var string $csrfToken
 */
?>
<h1>Forgot your password?</h1>

<?php if ($sent): ?>
    <p style="color:var(--strat-color-green);">If that email matches an account, a reset link is on its way. Check your inbox — the link expires in 60 minutes.</p>
    <p><a href="<?= e(route('/login')) ?>">Back to log in</a></p>
<?php else: ?>
    <p style="color:var(--strat-muted-text);">Enter the email address on your account and we'll send you a link to reset your password.</p>

    <form method="post" action="<?= e(route('/forgot-password')) ?>">
        <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">

        <p>
            <label for="email">Email</label><br>
            <input type="email" id="email" name="email" required autofocus>
        </p>

        <button type="submit">Send reset link</button>
    </form>

    <p><a href="<?= e(route('/login')) ?>">Back to log in</a></p>
<?php endif; ?>
