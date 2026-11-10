<section class="hero">
    <div class="wrap">
        <h1>This area isn't for your account.</h1>
        <p class="lead">This page is for <?= e($needed) ?> accounts. You're signed in as <?= e(role_label($_SESSION['user']['role'] ?? 'customer')) ?>.</p>
        <a class="btn" href="<?= BASE_URL ?><?= e(role_home($_SESSION['user']['role'] ?? 'customer')) ?>">Go to my page</a>
    </div>
</section>
