<form method="post" action="<?= BASE_URL ?>/favorites/update" class="favorite-form" data-favorite-form
      data-favorite-id="<?= (int)$favoriteProduct['id'] ?>">
    <input type="hidden" name="csrf" value="<?= $csrf ?>">
    <input type="hidden" name="back" value="<?= e(current_path()) ?>">
    <input type="hidden" name="id" value="<?= (int)$favoriteProduct['id'] ?>">
    <input type="hidden" name="favorite" value="<?= favorites_has($favoriteProduct['id']) ? '0' : '1' ?>">
    <?php require APP_PATH . '/views/partials/favorite_button.php'; ?>
</form>
