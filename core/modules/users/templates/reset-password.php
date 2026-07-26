<?php
/**
 * @var string $token
 * @var bool $valid
 * @var string|null $error
 * @var string $csrfToken
 */
?>
<h1>Reset your password</h1>

<?php if (!$valid): ?>
    <p style="color:#b00020;"><?= e($error ?? 'This reset link is invalid or has expired.') ?></p>
    <p><a href="<?= e(route('/forgot-password')) ?>">Request a new link</a></p>
<?php else: ?>
    <?php if ($error !== null): ?>
        <p style="color:#b00020;"><?= e($error) ?></p>
    <?php endif; ?>

    <form method="post" action="<?= e(route('/reset-password')) ?>">
        <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
        <input type="hidden" name="token" value="<?= e($token) ?>">

        <p>
            <label for="password">New password</label><br>
            <input type="password" id="password" name="password" required minlength="8" autofocus>
        </p>

        <p>
            <label for="password_confirm">Confirm new password</label><br>
            <input type="password" id="password_confirm" name="password_confirm" required minlength="8">
        </p>

        <button type="submit">Reset password</button>
    </form>
<?php endif; ?>
