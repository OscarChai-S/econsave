<label class="sr" for="sort">Sort products</label>
<select id="sort" name="sort" data-autosubmit>
    <?php foreach (product_sort_options() as $key => $label): ?>
        <option value="<?= $key ?>" <?= $sort === $key ? 'selected' : '' ?>><?= $label ?></option>
    <?php endforeach; ?>
</select>
<noscript><button class="btn-small" type="submit">Apply</button></noscript>
