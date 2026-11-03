<?php
// Categories are now a filter on the Shop page. These old links still work and just send people there.
function category_index() {
    redirect('/#categories');
}

// URL: /category/view/<slug>
function category_view($slug = '') {
    redirect('/shop?category=' . rawurlencode($slug));
}
