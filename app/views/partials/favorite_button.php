<?php
$isFavorite = favorites_has($favoriteProduct['id']);
$favoriteLabel = ($isFavorite ? 'Remove ' : 'Add ') . $favoriteProduct['name'] . ($isFavorite ? ' from favorites' : ' to favorites');
if (!empty($favoriteTextOnly)) $favoriteLabel = ($isFavorite ? 'Saved. ' : 'Save. ') . $favoriteLabel;
?>
<button class="favorite-button" type="submit"
        <?= isset($favoriteFormId) ? 'form="' . e($favoriteFormId) . '"' : '' ?>
        aria-label="<?= e($favoriteLabel) ?>" title="<?= e($favoriteLabel) ?>"
        aria-pressed="<?= $isFavorite ? 'true' : 'false' ?>"
        data-favorite-button data-favorite-id="<?= (int)$favoriteProduct['id'] ?>" data-favorite-name="<?= e($favoriteProduct['name']) ?>">
    <?php if (!empty($favoriteTextOnly)): ?>
        <span data-favorite-label><?= $isFavorite ? 'Saved' : 'Save' ?></span>
    <?php else: ?>
        <?= heart_icon() ?>
    <?php endif; ?>
</button>
