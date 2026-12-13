<section class="section">
    <div class="wrap console">
        <?php $panel = 'admin'; $here = 'categories'; require APP_PATH . '/views/partials/panel_nav.php'; ?>
        <div class="console-main">
            <div class="console-head"><div><h1>Categories</h1><p class="sub">Each category appears on the home page. Top and left position its bubble on the shop map as percentages from 0 to 100.</p></div></div>

            <?php foreach (array_merge($categories, [['id' => 0, 'name' => '', 'icon' => '', 'blurb' => '', 'bubble_top' => 50, 'bubble_left' => 50]]) as $c): ?>
                <form method="post" action="<?= BASE_URL ?>/admin/category_save" class="box cat-form" novalidate>
                    <input type="hidden" name="csrf" value="<?= $csrf ?>"><input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
                    <h2><?= (int)$c['id'] === 0 ? 'Add a category' : e($c['icon']) . ' ' . e($c['name']) ?></h2>
                    <div class="form-grid cat-grid">
                        <div class="field"><label for="c<?= (int)$c['id'] ?>_name">Name</label>
                            <input type="text" id="c<?= (int)$c['id'] ?>_name" name="name" value="<?= e($c['name']) ?>"></div>
                        <div class="field"><label for="c<?= (int)$c['id'] ?>_icon">Icon (emoji)</label>
                            <input type="text" id="c<?= (int)$c['id'] ?>_icon" name="icon" value="<?= e($c['icon']) ?>" maxlength="16"></div>
                        <div class="field full"><label for="c<?= (int)$c['id'] ?>_blurb">Short description</label>
                            <input type="text" id="c<?= (int)$c['id'] ?>_blurb" name="blurb" value="<?= e($c['blurb']) ?>" maxlength="160"></div>
                        <div class="field"><label for="c<?= (int)$c['id'] ?>_top">Bubble top (%)</label>
                            <input type="number" id="c<?= (int)$c['id'] ?>_top" name="bubble_top" min="0" max="100" value="<?= (int)$c['bubble_top'] ?>"></div>
                        <div class="field"><label for="c<?= (int)$c['id'] ?>_left">Bubble left (%)</label>
                            <input type="number" id="c<?= (int)$c['id'] ?>_left" name="bubble_left" min="0" max="100" value="<?= (int)$c['bubble_left'] ?>"></div>
                    </div>
                    <button class="btn" type="submit"><?= (int)$c['id'] === 0 ? 'Add category' : 'Save' ?></button>
                </form>
            <?php endforeach; ?>
        </div>
    </div>
</section>
