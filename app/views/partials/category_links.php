<?php
$categoryPhotos = [
    'fresh-produce' => 'cameron-tomatoes', 'meat-seafood' => 'fresh-prawns',
    'dairy-eggs' => 'grade-a-eggs', 'bakery' => 'wholemeal-bread',
    'drinks' => 'orange-juice-1-l', 'household' => 'dish-soap',
];
?>
<?php if ($categories): ?>
<nav class="category-grid" aria-label="Shop by category">
    <?php foreach ($categories as $c): ?>
        <a href="<?= BASE_URL ?>/shop?category=<?= e(rawurlencode($c['slug'])) ?>">
            <?php if (isset($categoryPhotos[$c['slug']])): ?>
                <img src="<?= BASE_URL ?>/assets/images/catalog/<?= $categoryPhotos[$c['slug']] ?>.webp" width="50" height="50" loading="lazy" alt="">
            <?php else: ?>
                <span aria-hidden="true"><?= e($c['icon']) ?></span>
            <?php endif; ?>
            <?= e($c['name']) ?>
        </a>
    <?php endforeach; ?>
</nav>
<?php endif; ?>
