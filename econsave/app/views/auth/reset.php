<section class="section">
    <div class="wrap">
        <div class="card">
            <h1>Choose a new password</h1>
            <?php if (!$valid): ?>
                <div class="alert alert-error" role="alert">This reset link has expired or has already been used.</div>
                <a class="btn" href="<?= BASE_URL ?>/auth/forgot">Request a new link</a>
            <?php else: ?>
                <?php if (!empty($errors['form'])): ?><div class="alert alert-error" role="alert"><?= e($errors['form']) ?></div><?php endif; ?>
                <form method="post" action="<?= BASE_URL ?>/auth/reset">
                    <input type="hidden" name="csrf" value="<?= $csrf ?>">
                    <p id="password-rules">Use 8 to 72 characters with an upper-case letter, a lower-case letter and a number.</p>
                    <div class="field">
                        <label for="reset-password">New password</label>
                        <input id="reset-password" type="password" name="password" autocomplete="new-password" minlength="8" maxlength="72" required aria-describedby="password-rules reset-password-error" <?= err_attr($errors, 'password') ?>>
                        <p class="field-error" id="reset-password-error"><?= err_text($errors, 'password') ?></p>
                    </div>
                    <div class="field">
                        <label for="reset-confirm">Confirm new password</label>
                        <input id="reset-confirm" type="password" name="confirm_password" autocomplete="new-password" minlength="8" maxlength="72" required aria-describedby="reset-confirm-error" <?= err_attr($errors, 'confirm_password') ?>>
                        <p class="field-error" id="reset-confirm-error"><?= err_text($errors, 'confirm_password') ?></p>
                    </div>
                    <button class="btn" type="submit">Save new password</button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</section>
