</main>
<footer class="site-footer">
    <div class="wrap">
        <nav aria-label="Help and orders">
            <a href="<?= BASE_URL ?>/support">Help and support</a>
            <?php if (!empty($_SESSION['user'])): ?>
                <span aria-hidden="true"> · </span>
                <a href="<?= BASE_URL ?>/order/history">My orders</a>
            <?php endif; ?>
        </nav>
        <p>&copy; <?= date('Y') ?> Econsave Marketplace. Shop fresh, waste less.</p>
    </div>
</footer>
<script src="<?= BASE_URL ?>/assets/js/main.js"></script>
</body>
</html>
