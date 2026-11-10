<?php
$panel = 'admin';
$here = 'support';
$inboxUrl = function ($changes = []) use ($q, $topic, $resolved) {
    $params = array_merge(['status' => $resolved ? 'resolved' : 'open', 'q' => $q, 'topic' => $topic], $changes);
    return BASE_URL . '/support/inbox?' . http_build_query(array_filter($params, function ($value) { return $value !== ''; }));
};
?>
<section class="section">
    <div class="wrap console">
        <?php require APP_PATH . '/views/partials/panel_nav.php'; ?>
        <div class="console-main">
            <div class="console-head"><h1>Support inbox</h1></div>
            <p>Review requests and contact the customer using their account email. Verify identity before any account-access action. Mark a request resolved only after the issue is handled.</p>
            <form class="support-filters" method="get" action="<?= BASE_URL ?>/support/inbox" role="search" aria-label="Search support requests">
                <input type="hidden" name="status" value="<?= $resolved ? 'resolved' : 'open' ?>">
                <div class="field">
                    <label for="support-q">Search requests</label>
                    <input type="search" id="support-q" name="q" value="<?= e($q) ?>" placeholder="Email, issue type or message">
                </div>
                <div class="field">
                    <label for="support-topic">Issue type</label>
                    <select id="support-topic" name="topic">
                        <option value="">All issue types</option>
                        <?php foreach ($topics as $key => $label): ?><option value="<?= e($key) ?>" <?= $topic === $key ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <button class="btn" type="submit">Search</button>
                <?php if ($q !== '' || $topic !== ''): ?><a class="support-clear" href="<?= e($inboxUrl(['q' => '', 'topic' => ''])) ?>">Clear filters</a><?php endif; ?>
            </form>
            <nav class="chips" aria-label="Request status"><a class="chip <?= !$resolved ? 'on' : '' ?>" <?= !$resolved ? 'aria-current="page"' : '' ?> href="<?= e($inboxUrl(['status' => 'open'])) ?>">Open</a><a class="chip <?= $resolved ? 'on' : '' ?>" <?= $resolved ? 'aria-current="page"' : '' ?> href="<?= e($inboxUrl(['status' => 'resolved'])) ?>">Resolved</a></nav>
            <?php if (!$messages): ?><div class="box empty-box"><p><?= $q !== '' || $topic !== '' ? 'No requests match your filters. Try another search or clear the filters.' : ($resolved ? 'No resolved requests yet.' : 'No open requests. New help requests will appear here.') ?></p></div><?php endif; ?>
            <?php foreach ($messages as $message): ?>
                <article class="box support-request">
                    <h2>#<?= (int)$message['id'] ?> · <?= e(ucfirst($message['topic'])) ?></h2>
                    <p><a href="mailto:<?= e($message['email']) ?>"><?= e($message['email']) ?></a> · <?= e(fmt_date($message['created_at'])) ?></p>
                    <p class="request-message"><?= nl2br(e($message['message'])) ?></p>
                    <?php if (!$resolved): ?><form method="post" action="<?= BASE_URL ?>/support/resolve"><input type="hidden" name="csrf" value="<?= $csrf ?>"><input type="hidden" name="id" value="<?= (int)$message['id'] ?>"><input type="hidden" name="back" value="<?= e('/support/inbox?' . http_build_query(['status' => 'open', 'q' => $q, 'topic' => $topic])) ?>"><button class="btn-small" type="submit">Mark resolved</button></form><?php endif; ?>
                </article>
            <?php endforeach; ?>
            <nav class="pagination" aria-label="Support pages">
                <?php if ($page > 1): ?><a href="<?= e($inboxUrl(['page' => $page - 1])) ?>">Previous</a><?php endif; ?>
                <?php if ($hasMore): ?><a href="<?= e($inboxUrl(['page' => $page + 1])) ?>">Next</a><?php endif; ?>
            </nav>
        </div>
    </div>
</section>
