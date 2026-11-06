<section class="section"><div class="wrap"><div class="card">
    <h1>Choose your password</h1>
    <p class="sub">Your temporary credentials expire after 24 hours. Choose a different password before using your account.</p>
    <?php if ($errors): ?><div class="alert alert-error" role="alert"><?= e($errors['form']) ?></div><?php endif; ?>
    <form method="post" action="<?= BASE_URL ?>/auth/change_password">
        <input type="hidden" name="csrf" value="<?= $csrf ?>">
        <div class="field"><label for="first-current">Temporary or current password</label><input id="first-current" type="password" name="current_password" autocomplete="current-password" required></div>
        <div class="field"><label for="first-password">New password</label><input id="first-password" type="password" name="password" autocomplete="new-password" maxlength="72" required aria-describedby="first-rules"></div>
        <div class="field"><label for="first-confirm">Confirm new password</label><input id="first-confirm" type="password" name="confirm_password" autocomplete="new-password" maxlength="72" required></div>
        <p class="hint" id="first-rules">Use 8 to 72 characters with upper-case, lower-case and a number.</p>
        <button class="btn" type="submit">Save password and return to login</button>
    </form>
    <p><a href="<?= BASE_URL ?>/auth/logout">Log out</a></p>
</div></div></section>
