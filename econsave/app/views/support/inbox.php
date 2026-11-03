<?php $panel = 'admin'; $here = 'support'; ?>
<section class="section">
    <div class="wrap console">
        <?php require APP_PATH . '/views/partials/panel_nav.php'; ?>
        <div class="console-main">
            <div class="console-head"><h1>Support inbox</h1></div>
            <p>Review requests and contact the customer using their account email. Verify identity before any account-access action. Mark a request resolved only after the issue is handled.</p>
            <nav class="chips" aria-label="Request status"><a class="chip <?= !$resolved ? 'on' : '' ?>" href="<?= BASE_URL ?>/support/inbox">Open</a><a class="chip <?= $resolved ? 'on' : '' ?>" href="<?= BASE_URL ?>/support/inbox?status=resolved">Resolved</a></nav>
            <?php if (!$messages): ?><div class="box empty-box"><p><?= $resolved ? 'No resolved requests yet.' : 'No open requests. New help requests will appear here.' ?></p></div><?php endif; ?>
            <?php foreach ($messages as $message): ?>
                <article class="box support-request">
                    <h2>#<?= (int)$message['id'] ?> · <?= e(ucfirst($message['topic'])) ?></h2>
                    <p><a href="mailto:<?= e($message['email']) ?>"><?= e($message['email']) ?></a> · <?= e(fmt_date($message['created_at'])) ?></p>
                    <p class="request-message"><?= nl2br(e($message['message'])) ?></p>
                    <?php if (!$resolved): ?><form method="post" action="<?= BASE_URL ?>/support/resolve"><input type="hidden" name="csrf" value="<?= $csrf ?>"><input type="hidden" name="id" value="<?= (int)$message['id'] ?>"><button class="btn-small" type="submit">Mark resolved</button></form><?php endif; ?>
                </article>
            <?php endforeach; ?>
            <nav class="pagination" aria-label="Support pages">
                <?php if ($page > 1): ?><a href="<?= BASE_URL ?>/support/inbox?status=<?= $resolved ? 'resolved' : 'open' ?>&amp;page=<?= $page - 1 ?>">Previous</a><?php endif; ?>
                <?php if ($hasMore): ?><a href="<?= BASE_URL ?>/support/inbox?status=<?= $resolved ? 'resolved' : 'open' ?>&amp;page=<?= $page + 1 ?>">Next</a><?php endif; ?>
            </nav>
        </div>
    </div>
</section>
