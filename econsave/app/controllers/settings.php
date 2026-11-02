<?php
// Colour vision modes. The three swatches preview each palette.
function settings_modes() {
    return [
        ['default',      'Default',       'The standard green theme for your role.',          ['#1f4d3a', '#7db36b', '#e8f1e1']],
        ['protanopia',   'Protanopia',    'Red-weak. Uses blue and yellow instead of green.', ['#0b3a5c', '#f2c744', '#e4effa']],
        ['deuteranopia', 'Deuteranopia',  'Green-weak. Uses blue and orange.',                ['#12365e', '#e69f00', '#e2eefa']],
        ['tritanopia',   'Tritanopia',    'Blue-weak. Uses wine red and pink.',               ['#4a1d36', '#f0a3bd', '#fbe9f0']],
        ['mono',         'Monochrome',    'Greys only, with stronger contrast.',              ['#1a1a1a', '#d9d9d9', '#efefef']],
    ];
}

// URL: /settings  (any logged-in user)
function settings_index() {
    require_login();
    render('settings/index', ['title' => 'Settings', 'modes' => settings_modes()]);
}
