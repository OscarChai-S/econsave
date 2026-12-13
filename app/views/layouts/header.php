<?php
$currentUser = $_SESSION['user'] ?? null;
$role = $currentUser['role'] ?? 'customer';
$isShop = $view === 'shop/index';
$navPage = explode('/', $view)[0];
if (in_array($navPage, ['product', 'category'], true)) $navPage = 'shop';
if ($view === 'order/checkout') $navPage = 'cart';
$cartCount = cart_count();
$favoriteCount = count(favorites_raw());
$shoppingAllowed = can_buy($role);
$homePath = role_home($role);
$homeLabel = $role === 'customer' ? 'Home' : panel_name($role);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#3c785f">
    <style media="(prefers-reduced-motion: no-preference)">@view-transition { navigation: auto; }</style>
    <title><?= e($title ?? 'Econsave') ?></title>
    <link rel="manifest" href="<?= e(BASE_URL) ?>/manifest.json">
    <link rel="apple-touch-icon" sizes="180x180" href="<?= e(BASE_URL) ?>/assets/images/app-icon-180.png">
    <!-- Browser tab icon: put your file at public/assets/images/favicon.ico -->
    <link rel="icon" href="<?= BASE_URL ?>/assets/images/favicon.ico">
    <!-- Restore the colour-vision mode chosen in Settings before the page paints -->
    <script>try{var m=localStorage.getItem('econsave_cb');if(m&&m!=='default')document.documentElement.setAttribute('data-cb',m);}catch(e){}</script>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css?v=<?= filemtime(dirname(APP_PATH) . '/public/assets/css/style.css') ?>">
    <noscript><style>
        .site-header { position: static; }
        .bar { flex-wrap: wrap; }
        .gear, .nav-toggle { display: none; }
        .bar .user-menu { grid-column: 1 / -1; flex-basis: 100%; max-width: none; order: 4; }
        .menu-panel { position: static; visibility: visible; opacity: 1; transform: none; width: 100%; }
        .menu-panel, .menu-links { display: flex; flex-wrap: wrap; align-items: center; }
        .menu-head { display: none; }
        .menu-foot { margin-left: auto; padding: 8px; border: 0; }
        @media (max-width: 860px) {
            .nav { grid-column: 1 / -1; margin: 0; }
            .nav-links { display: flex; position: static; padding: 0; box-shadow: none; margin-right: auto; }
        }
    </style></noscript>
</head>
<body data-role="<?= e($role) ?>">
<a class="skip" href="#main">Skip to content</a>
<header class="site-header">
    <div class="wrap bar">
        <div class="brand-wrap">
            <a class="brand" href="<?= BASE_URL . e($homePath) ?>" aria-label="<?= e($homeLabel) ?>">
                <?php if (is_file(dirname(APP_PATH) . '/public/assets/images/logo.png')): ?>
                    <img src="<?= BASE_URL ?>/assets/images/logo.png" alt="Econsave">
                <?php else: ?>
                    <span class="brand-name">Econsave</span>
                <?php endif; ?>
            </a>
        </div>
        <?php if ($shoppingAllowed): ?>
        <form class="header-search" method="get" action="<?= BASE_URL ?>/shop" role="search">
            <label class="sr" for="header-q">Search the shop</label>
            <input id="header-q" type="search" name="q" <?= $isShop ? 'form="shop-filters"' : '' ?> placeholder="Search products" autocomplete="off" value="<?= e(get_str('q')) ?>">
            <button type="submit" <?= $isShop ? 'form="shop-filters"' : '' ?> aria-label="Search"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg></button>
        </form>
        <?php endif; ?>
        <?php if ($role !== 'admin'): ?>
        <button class="nav-toggle" type="button" aria-label="Menu" aria-expanded="false" aria-controls="nav-links">☰</button>
        <nav class="nav" id="nav" aria-label="Main navigation">
            <div class="nav-links" id="nav-links">
                <a href="<?= BASE_URL . e($homePath) ?>" <?= $role === 'customer' ? 'data-home-section="home"' : '' ?> <?= $view === 'home/index' && $role === 'customer' || $view === $role . '/dashboard' ? 'aria-current="page"' : '' ?>><span class="nav-selection" aria-hidden="true"></span><?= e($homeLabel) ?></a>
                <?php if ($shoppingAllowed): ?>
                <a href="<?= BASE_URL ?>/shop" <?= $navPage === 'shop' ? 'aria-current="page"' : '' ?>><span class="nav-selection" aria-hidden="true"></span>Shop</a>
                <?php endif; ?>
                <?php if ($currentUser && can_sell($role)): ?>
                <a href="<?= BASE_URL ?>/sell" <?= $navPage === 'sell' ? 'aria-current="page"' : '' ?>><span class="nav-selection" aria-hidden="true"></span>Sell</a>
                <?php endif; ?>
            </div>
            <?php if ($shoppingAllowed): ?>
            <a class="cart-link" href="<?= BASE_URL ?>/cart" <?= $navPage === 'cart' ? 'aria-current="page"' : '' ?>>
                <?= cart_icon() ?>
                <span class="sr">Cart</span>
                <span class="badge" data-cart-count aria-label="<?= $cartCount ?> <?= $cartCount === 1 ? 'item' : 'items' ?>" <?= $cartCount === 0 ? 'hidden' : '' ?>><?= $cartCount > 99 ? '99+' : $cartCount ?></span>
                <span class="nav-selection" aria-hidden="true"></span>
            </a>
            <a class="favorites-link" href="<?= BASE_URL ?>/favorites" <?= $navPage === 'favorites' ? 'aria-current="page"' : '' ?>>
                <?= heart_icon() ?>
                <span class="sr">Favorites</span>
                <span class="badge" data-favorites-badge aria-label="<?= $favoriteCount ?> <?= $favoriteCount === 1 ? 'favorite' : 'favorites' ?>" <?= $favoriteCount === 0 ? 'hidden' : '' ?>><?= $favoriteCount > 99 ? '99+' : $favoriteCount ?></span>
                <span class="nav-selection" aria-hidden="true"></span>
            </a>
            <?php endif; ?>
        </nav>
        <?php endif; ?>
            <div class="user-menu<?= $currentUser ? ' has-account' : '' ?>">
                <button class="gear<?= $currentUser ? ' account-control' : '' ?>" id="user-menu-btn" type="button"
                        aria-label="<?= e($currentUser ? 'Account and settings for ' . $currentUser['name'] . ', ' . role_label($role) : 'Account and settings') ?>"
                        aria-expanded="false" aria-controls="user-menu-panel">
                    <?php if ($currentUser): ?>
                        <span class="avatar small" aria-hidden="true"><?= profile_visual($currentUser) ?></span>
                        <span class="account-identity">
                            <span class="account-name"><?= e($currentUser['name']) ?></span>
                            <span class="account-role"><?= e(role_label($role)) ?></span>
                        </span>
                    <?php endif; ?>
                    <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06A1.65 1.65 0 0 0 4.68 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06A1.65 1.65 0 0 0 9 4.68a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06A1.65 1.65 0 0 0 19.4 9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
                </button>
                <div class="menu-panel" id="user-menu-panel" role="region" aria-labelledby="user-menu-title">
                    <div class="menu-head">
                        <strong id="user-menu-title">Settings</strong>
                    </div>
                    <div class="menu-links">
                        <?php if ($currentUser): ?>
                            <?php foreach (menu_links($role) as $link): ?>
                                <a href="<?= BASE_URL . e($link[1]) ?>"><?= e($link[0]) ?></a>
                            <?php endforeach; ?>
                            <a href="<?= BASE_URL ?>/auth/forgot" <?= $view === 'auth/forgot' ? 'aria-current="page"' : '' ?>>Password recovery</a>
                        <?php else: ?>
                            <a href="<?= BASE_URL ?>/settings" <?= $navPage === 'settings' ? 'aria-current="page"' : '' ?>>Theme</a>
                            <a href="<?= BASE_URL ?>/vendor/apply" <?= $view === 'vendor/apply' ? 'aria-current="page"' : '' ?>>Become a vendor</a>
                        <?php endif; ?>
                    </div>
                    <div class="menu-foot">
                        <?php if ($currentUser): ?>
                            <a class="btn-small" href="<?= BASE_URL ?>/auth/logout">Log out</a>
                        <?php else: ?>
                            <a class="btn-small" href="<?= BASE_URL ?>/auth/login" <?= $view === 'auth/index' ? 'aria-current="page"' : '' ?>>Login</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
    </div>
</header>
<main id="main">
<div class="sr" id="live-feedback" role="status" aria-live="polite" aria-atomic="true" hidden></div>
<?php if (!empty($_SESSION['notice'])): list($noticeType, $noticeText) = $_SESSION['notice']; unset($_SESSION['notice']); ?>
    <div class="toast toast-<?= e($noticeType) ?>" role="status"><?= e($noticeText) ?></div>
<?php endif; ?>
