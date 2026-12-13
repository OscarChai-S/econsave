<?php
// Colour vision modes. The three swatches preview each palette.
function settings_modes() {
    return [
        ['default',      'Default',       'Garden green navigation on a white page.',          ['#3c785f', '#cde6d3', '#f1f5ee']],
        ['protanopia',   'Protanopia',    'Red-weak. Uses blue and yellow instead of green.', ['#0b3a5c', '#f2c744', '#e4effa']],
        ['deuteranopia', 'Deuteranopia',  'Green-weak. Uses blue and orange.',                ['#12365e', '#e69f00', '#e2eefa']],
        ['tritanopia',   'Tritanopia',    'Blue-weak. Uses wine red and pink.',               ['#4a1d36', '#f0a3bd', '#fbe9f0']],
        ['mono',         'Monochrome',    'Greys only, with stronger contrast.',              ['#1a1a1a', '#d9d9d9', '#efefef']],
    ];
}

// URL: /settings  (any logged-in user)
function settings_index() {
    render('settings/index', ['title' => 'Colour vision', 'modes' => settings_modes()]);
}
