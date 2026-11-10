<section class="section"><div class="wrap console">
    <?php $panel = 'admin'; $here = 'recovery'; require APP_PATH . '/views/partials/panel_nav.php'; ?>
    <div class="console-main"><h1>Account access requests</h1>
        <p>Requests and contact details are claims. Verify identity using an established contact or in-person handoff before resetting an account.</p>
        <nav class="chips" aria-label="Request status"><?php foreach (['submitted', 'completed', 'rejected'] as $filter): ?><a class="chip <?= $status === $filter ? 'on' : '' ?>" href="<?= BASE_URL ?>/admin/recovery_requests?status=<?= $filter ?>"><?= ucfirst($filter) ?></a><?php endforeach; ?></nav>
        <?php if (!$requests): ?><p class="empty">No <?= e($status) ?> requests.</p><?php endif; ?>
        <?php foreach ($requests as $request): ?><p><a href="<?= BASE_URL ?>/admin/recovery_request/<?= (int)$request['id'] ?>">Request #<?= (int)$request['id'] ?> · <?= e($request['claimed_username']) ?></a> · <?= e(fmt_date($request['created_at'])) ?></p><?php endforeach; ?>
    </div>
</div></section>
