<section class="section"><div class="wrap">
    <h1>Local test email capture</h1>
    <p>Development messages only. No external delivery or real mailbox ownership is demonstrated. The latest 50 messages are shown; storage remains private.</p>
    <?php if (!$messages): ?><p>No messages captured yet.</p><?php endif; ?>
    <?php foreach ($messages as $message): ?>
        <article class="box">
            <h2><?= e($message['subject'] ?? '') ?></h2>
            <p>To: <?= e($message['to'] ?? '') ?> · <?= e($message['captured_at'] ?? '') ?></p>
            <pre class="mail-body"><?= e($message['body'] ?? '') ?></pre>
            <?php if (preg_match_all('~' . preg_quote(PASSWORD_RESET_ORIGIN, '~') . '/(?:account/verify|auth/reset)\?token=[a-f0-9]{64}~', $message['body'] ?? '', $links)): ?>
                <?php foreach ($links[0] as $link): ?><p><a href="<?= e($link) ?>" rel="noreferrer">Open captured token flow</a></p><?php endforeach; ?>
            <?php endif; ?>
        </article>
    <?php endforeach; ?>
    <a href="<?= BASE_URL ?>/admin">Back to administration</a>
</div></section>
