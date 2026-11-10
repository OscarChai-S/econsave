<section class="section"><div class="wrap console">
    <?php $panel = 'admin'; $here = 'applications'; require APP_PATH . '/views/partials/panel_nav.php'; ?>
    <div class="console-main"><h1>Vendor applications</h1>
        <nav class="chips" aria-label="Application status"><?php foreach (['submitted', 'approved', 'rejected', 'withdrawn'] as $filter): ?><a class="chip <?= $status === $filter ? 'on' : '' ?>" href="<?= BASE_URL ?>/admin/vendor_applications?status=<?= $filter ?>"><?= ucfirst($filter) ?></a><?php endforeach; ?></nav>
        <?php if (!$applications): ?><p class="empty">No <?= e($status) ?> applications.</p><?php else: ?>
            <div class="table-wrap"><table class="table"><thead><tr><th>Store</th><th>Applicant</th><th>SSM number</th><th>Updated</th><th>Review</th></tr></thead><tbody>
            <?php foreach ($applications as $application): ?><tr><td><?= e($application['store_name']) ?></td><td><?= e($application['applicant_username'] ?? $application['contact_name']) ?><?= $application['applicant_user_id'] === null ? ' (guest)' : '' ?></td><td><?= e($application['business_reg_no']) ?></td><td><?= e(fmt_date($application['updated_at'])) ?></td><td><a href="<?= BASE_URL ?>/admin/vendor_application/<?= (int)$application['id'] ?>">Open application</a></td></tr><?php endforeach; ?>
            </tbody></table></div>
        <?php endif; ?>
        <p><a href="<?= BASE_URL ?>/admin/vendors">Existing vendors and legacy pending accounts</a></p>
    </div>
</div></section>
