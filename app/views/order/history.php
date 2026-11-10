<section class="page-head">
    <div class="wrap">
        <h1>My orders</h1>
        <p class="lead">Your past and current Econsave orders.</p>
    </div>
</section>

<section class="section">
    <div class="wrap">
        <?php if (!$orders): ?>
            <div class="box empty-box"><p>You haven't placed any orders yet.</p><a class="btn" href="<?= BASE_URL ?>/#categories">Start shopping</a></div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Order</th><th>Date</th><th>Items</th><th>Total</th><th>Status</th><th><span class="sr">Details</span></th></tr></thead>
                    <tbody>
                    <?php foreach ($orders as $o): ?>
                        <tr>
                            <td><strong><?= e($o['order_no']) ?></strong></td>
                            <td><?= e(fmt_date($o['created_at'])) ?></td>
                            <td><?= (int)$o['item_count'] ?></td>
                            <td><?= money($o['total']) ?></td>
                            <td><span class="pill pill-<?= e($o['status']) ?>"><?= e(status_label($o['status'])) ?></span></td>
                            <td><a class="link-btn" href="<?= BASE_URL ?>/order/view/<?= e($o['order_no']) ?>">View</a></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</section>
