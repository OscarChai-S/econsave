<?php /* needs $panel ('vendor' | 'staff' | 'admin') and $here (key of the open page) */ ?>
<nav class="side-nav" aria-label="<?= e(panel_name($panel)) ?>">
    <p class="side-title"><?= e(panel_name($panel)) ?></p>
    <?php foreach (panel_links($panel) as $link): ?>
        <a href="<?= BASE_URL . e($link[1]) ?>" <?= $here === $link[2] ? 'aria-current="page"' : '' ?>><?= e($link[0]) ?></a>
    <?php endforeach; ?>
</nav>
