<div class="stats">
    <?php foreach ($stats as $label => $value): ?>
        <div class="stat"><span><?= e($label) ?></span><strong><?= e($value) ?></strong></div>
    <?php endforeach; ?>
</div>
