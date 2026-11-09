<section class="section"><div class="wrap"><div class="card">
    <h1>Owner account recovery</h1>
    <p>Recovery goes only to the owner address configured by the local operator. This address cannot be used to log in.</p>
    <?php if ($errors): ?><div class="alert alert-error" role="alert"><?= e($errors['form']) ?></div><?php endif; ?>
    <?php if ($sent): ?><div class="alert alert-ok" role="status">If the configured owner account is eligible, a recovery link has been requested. It expires in 30 minutes.</div><?php endif; ?>
    <?php if ($available): ?><form method="post" action="<?= BASE_URL ?>/auth/owner_recovery"><input type="hidden" name="csrf" value="<?= $csrf ?>"><button class="btn" type="submit">Request owner recovery link</button></form>
    <?php else: ?><p>Owner email recovery is not configured. Contact another authorized administrator or use the documented owner-controlled local recovery command.</p><?php endif; ?>
    <p><a href="<?= BASE_URL ?>/auth/login">Back to log in</a></p>
</div></div></section>
