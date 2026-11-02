<?php /* needs $bars = ['Mon' => 420, ...] */ $maxBar = max(1, max($bars)); ?>
<div class="bars" role="img" aria-label="Sales for the last 7 days, from <?= e(array_key_first($bars)) ?> to <?= e(array_key_last($bars)) ?>">
    <?php foreach ($bars as $label => $value): ?>
        <div class="bar-col">
            <span class="bar-val"><?= number_format($value) ?></span>
            <div class="bar-track"><div class="bar-fill" style="height: <?= round($value / $maxBar * 100) ?>%"></div></div>
            <span class="bar-label"><?= e($label) ?></span>
        </div>
    <?php endforeach; ?>
</div>
