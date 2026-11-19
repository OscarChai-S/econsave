<?php
$isFavoritesView = $view === 'favorites/index';
$favoriteCount = count(favorites_raw());
?>
<nav class="shopping-tabs" aria-label="Cart and favorites">
    <a class="shopping-tab" href="<?= BASE_URL ?>/cart" data-shopping-tab="cart" <?= !$isFavoritesView ? 'aria-current="page"' : '' ?>>
        <span class="shopping-tab-selection" aria-hidden="true"></span>
        <span>Cart</span>
        <span class="shopping-tab-count" data-cart-count aria-label="<?= $cartCount ?> <?= $cartCount === 1 ? 'item' : 'items' ?>" <?= $cartCount === 0 ? 'hidden' : '' ?>><?= $cartCount > 99 ? '99+' : $cartCount ?></span>
    </a>
    <a class="shopping-tab" href="<?= BASE_URL ?>/favorites" data-shopping-tab="favorites" <?= $isFavoritesView ? 'aria-current="page"' : '' ?>>
        <span class="shopping-tab-selection" aria-hidden="true"></span>
        <?= heart_icon() ?>
        <span>Favorites</span>
        <span class="shopping-tab-count" data-favorites-tab-count aria-label="<?= $favoriteCount ?> <?= $favoriteCount === 1 ? 'favorite' : 'favorites' ?>" <?= $favoriteCount === 0 ? 'hidden' : '' ?>><?= $favoriteCount > 99 ? '99+' : $favoriteCount ?></span>
    </a>
</nav>
