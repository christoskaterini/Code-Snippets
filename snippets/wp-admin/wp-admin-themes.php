<?php
/**
 * WP Admin Themes - switchable from an icon in the admin bar.
 * Fluent Snippets: Run on "Admin Only". Disable any earlier dark-theme snippet first.
 *
 * Engine: the whole admin screen is inverted once and media is flipped back, so every
 * plugin screen follows automatically. Each theme then maps the screen between its
 * palette's background and text colors with a color filter (palettes inspired by
 * popular editor themes). Light themes skip the inversion and only re-tint.
 * Rounded corners apply to every theme (including Light).
 */

/* ------------------------------------------------------------------ */
/* Theme table                                                         */
/* ------------------------------------------------------------------ */
/**
 * i      : inversion strength (dark themes only)
 * tint   : [darkest color, lightest color] the screen is mapped between
 * light  : true for light themes (no inversion)
 * c      : pre-calculated colors that come out right AFTER the filter:
 *          card, btn, btnh, btntxt, link, linkh, focus, menu, mbg, msub, mhover
 */
function wpdt_themes() {
    return [
        'off' => ['label' => 'Light (default)', 'group' => 'Light', 'dot' => null, 'light' => true],

        'solarl' => ['label' => 'Solarized Light', 'group' => 'Light', 'dot' => '#268bd2', 'light' => true,
            'tint' => [[7, 54, 66], [255, 251, 240]],
            'c' => ['btn' => '#206ed3', 'btnh' => '#164893', 'btntxt' => '#ffffff', 'link' => '#1955ad', 'linkh' => '#143575', 'focus' => '#206ed3', 'menu' => '#206ed3']],
        'latte' => ['label' => 'Catppuccin Latte', 'group' => 'Light', 'dot' => '#1e66f5', 'light' => true,
            'tint' => [[30, 36, 80], [250, 251, 255]],
            'c' => ['btn' => '#004ef0', 'btnh' => '#0038bc', 'btntxt' => '#ffffff', 'link' => '#004ef0', 'linkh' => '#6175fc', 'focus' => '#004ef0', 'menu' => '#004ef0']],
        'nordl' => ['label' => 'Nord Light', 'group' => 'Light', 'dot' => '#5e81ac', 'light' => true,
            'tint' => [[46, 52, 64], [247, 249, 252]],
            'c' => ['btn' => '#3d6492', 'btnh' => '#244672', 'btntxt' => '#ffffff', 'link' => '#3d6492', 'linkh' => '#698daf', 'focus' => '#3d6492', 'menu' => '#3d6492']],
        'gruvl' => ['label' => 'Gruvbox Light', 'group' => 'Light', 'dot' => '#458588', 'light' => true,
            'tint' => [[60, 56, 54], [255, 247, 214]],
            'c' => ['btn' => '#0c6783', 'btnh' => '#005169', 'btntxt' => '#ffffff', 'link' => '#085979', 'linkh' => '#960300', 'focus' => '#0c6783', 'menu' => '#0c6783']],

        'soft' => ['label' => 'Soft Dark', 'group' => 'Dark', 'dot' => null, 'i' => 0.88, 'tint' => null, 'c' => null],

        'github' => ['label' => 'GitHub Dark', 'group' => 'Dark', 'dot' => '#1f6feb', 'i' => 0.98,
            'tint' => [[13, 17, 23], [240, 246, 252]],
            'c' => ['card' => '#f8f9fa', 'btn' => '#349dff', 'btnh' => '#2b89ff', 'btntxt' => '#ffffff', 'link' => '#196ece', 'linkh' => '#045093', 'focus' => '#349dff', 'menu' => '#1068f1', 'mbg' => '#050607', 'msub' => '#000000', 'mhover' => '#121314'],
            'cf' => ['card' => '#f3f4f5', 'btn' => '#3a9dff', 'btnh' => '#318aff', 'btntxt' => '#ffffff', 'link' => '#1d6fcb', 'linkh' => '#095292', 'focus' => '#3a9dff', 'menu' => '#1469ec', 'mbg' => '#0a0b0c', 'msub' => '#000000', 'mhover' => '#161718']],
        'dracula' => ['label' => 'Dracula', 'group' => 'Dark', 'dot' => '#bd93f9', 'i' => 0.98,
            'tint' => [[40, 42, 54], [248, 248, 242]],
            'c' => ['card' => '#f2f3f9', 'btn' => '#8851dd', 'btnh' => '#552e93', 'btntxt' => '#ffffff', 'link' => '#004688', 'linkh' => '#f346ac', 'focus' => '#8851dd', 'menu' => '#b982ff', 'mbg' => '#0a0b11', 'msub' => '#000000', 'mhover' => '#1e202e'],
            'cf' => ['card' => '#edeff4', 'btn' => '#8853da', 'btnh' => '#573192', 'btntxt' => '#ffffff', 'link' => '#004884', 'linkh' => '#ee49aa', 'focus' => '#8853da', 'menu' => '#b782ff', 'mbg' => '#0f1016', 'msub' => '#000000', 'mhover' => '#222431']],
        'nord' => ['label' => 'Nord', 'group' => 'Dark', 'dot' => '#5e81ac', 'i' => 0.98,
            'tint' => [[46, 52, 64], [236, 239, 244]],
            'c' => ['card' => '#eef0f7', 'btn' => '#77a2d4', 'btnh' => '#4e7598', 'btntxt' => '#ffffff', 'link' => '#125b68', 'linkh' => '#245d52', 'focus' => '#77a2d4', 'menu' => '#3e689a', 'mbg' => '#0d0f15', 'msub' => '#000000', 'mhover' => '#181d27'],
            'cf' => ['card' => '#eaecf2', 'btn' => '#78a0d0', 'btnh' => '#507597', 'btntxt' => '#ffffff', 'link' => '#165c69', 'linkh' => '#275f53', 'focus' => '#78a0d0', 'menu' => '#406999', 'mbg' => '#11131a', 'msub' => '#000000', 'mhover' => '#1c212b']],
        'tokyo' => ['label' => 'Tokyo Night', 'group' => 'Dark', 'dot' => '#7aa2f7', 'i' => 0.98,
            'tint' => [[26, 27, 38], [192, 202, 245]],
            'c' => ['card' => '#edf1f8', 'btn' => '#114483', 'btnh' => '#011d3f', 'btntxt' => '#ffffff', 'link' => '#002f60', 'linkh' => '#5e1d68', 'focus' => '#114483', 'menu' => '#94c8ff', 'mbg' => '#0b0e16', 'msub' => '#000000', 'mhover' => '#13181f'],
            'cf' => ['card' => '#e9edf4', 'btn' => '#154783', 'btnh' => '#062142', 'btntxt' => '#ffffff', 'link' => '#00315d', 'linkh' => '#5f2169', 'focus' => '#154783', 'menu' => '#93c5ff', 'mbg' => '#0f131a', 'msub' => '#000000', 'mhover' => '#171c22']],
        'onedark' => ['label' => 'One Dark', 'group' => 'Dark', 'dot' => '#61afef', 'i' => 0.98,
            'tint' => [[40, 44, 52], [220, 223, 228]],
            'c' => ['card' => '#fcfdff', 'btn' => '#0066c3', 'btnh' => '#004a9e', 'btntxt' => '#ffffff', 'link' => '#0066c3', 'linkh' => '#00758b', 'focus' => '#0066c3', 'menu' => '#4fbdff', 'mbg' => '#010204', 'msub' => '#000000', 'mhover' => '#15171d'],
            'cf' => ['card' => '#f7f8fa', 'btn' => '#0066bd', 'btnh' => '#004b99', 'btntxt' => '#ffffff', 'link' => '#0066bd', 'linkh' => '#007487', 'focus' => '#0066bd', 'menu' => '#51bbff', 'mbg' => '#060709', 'msub' => '#000000', 'mhover' => '#191b21']],
        'mocha' => ['label' => 'Catppuccin', 'group' => 'Dark', 'dot' => '#cba6f7', 'i' => 0.98,
            'tint' => [[30, 30, 46], [217, 224, 250]],
            'c' => ['card' => '#f9f9fa', 'btn' => '#612671', 'btnh' => '#1e2458', 'btntxt' => '#ffffff', 'link' => '#104581', 'linkh' => '#004f72', 'focus' => '#612671', 'menu' => '#f0b5ff', 'mbg' => '#060606', 'msub' => '#000000', 'mhover' => '#161617'],
            'cf' => ['card' => '#f5f4f5', 'btn' => '#632972', 'btnh' => '#22285a', 'btntxt' => '#ffffff', 'link' => '#144781', 'linkh' => '#00506f', 'focus' => '#632972', 'menu' => '#ecb3fb', 'mbg' => '#0b0b0b', 'msub' => '#000000', 'mhover' => '#1a1a1c']],
        'solard' => ['label' => 'Solarized Dark', 'group' => 'Dark', 'dot' => '#268bd2', 'i' => 0.98,
            'tint' => [[0, 43, 54], [238, 232, 213]],
            'c' => ['card' => '#f0f7fc', 'btn' => '#2d90ff', 'btnh' => '#196fe7', 'btntxt' => '#ffffff', 'link' => '#196fe7', 'linkh' => '#1a918f', 'focus' => '#2d90ff', 'menu' => '#2582ff', 'mbg' => '#020a0f', 'msub' => '#000000', 'mhover' => '#091c29'],
            'cf' => ['card' => '#ebf3f7', 'btn' => '#3390ff', 'btnh' => '#1d70e3', 'btntxt' => '#ffffff', 'link' => '#1d70e3', 'linkh' => '#1f918f', 'focus' => '#3390ff', 'menu' => '#2982fa', 'mbg' => '#070f13', 'msub' => '#000000', 'mhover' => '#0e202d']],
        'gruvd' => ['label' => 'Gruvbox Dark', 'group' => 'Dark', 'dot' => '#d79921', 'i' => 0.98,
            'tint' => [[40, 40, 40], [235, 219, 178]],
            'c' => ['card' => '#eeebee', 'btn' => '#cb6800', 'btnh' => '#b94500', 'btntxt' => '#ffffff', 'link' => '#23617f', 'linkh' => '#005215', 'focus' => '#cb6800', 'menu' => '#e9a200', 'mbg' => '#161216', 'msub' => '#000000', 'mhover' => '#312c33'],
            'cf' => ['card' => '#eae6e9', 'btn' => '#c66800', 'btnh' => '#b54600', 'btntxt' => '#ffffff', 'link' => '#27627f', 'linkh' => '#005316', 'focus' => '#c66800', 'menu' => '#e5a100', 'mbg' => '#1a171a', 'msub' => '#000000', 'mhover' => '#342f36']],

        'red' => ['label' => 'Dark Red', 'group' => 'Dark', 'dot' => '#ff4b3a', 'i' => 0.93, 'tint' => null,
            'c' => ['card' => '#f5f5f5', 'btn' => '#ff7636', 'btnh' => '#ff6533', 'btntxt' => '#00000f',
                    'link' => '#f74f3d', 'linkh' => '#ae3422', 'focus' => '#ff631e', 'menu' => '#ff2300',
                    'mbg' => '#000000', 'msub' => '#070706', 'mhover' => '#070706']],

        'blue' => ['label' => 'Dark Blue', 'group' => 'Dark', 'dot' => '#3b82f6', 'i' => 0.97,
            'tint' => [[11, 18, 32], [226, 232, 240]],
            'c' => ['card' => '#f2f5ff', 'btn' => '#2d84ff', 'btnh' => '#1160c2', 'btntxt' => '#080012',
                    'link' => '#1160c2', 'linkh' => '#003473', 'focus' => '#2d84ff', 'menu' => '#3486ff'],
            'cf' => ['card' => '#ebeef8', 'btn' => '#3685ff', 'btnh' => '#1862be', 'btntxt' => '#ffffff', 'link' => '#1862be', 'linkh' => '#043871', 'focus' => '#3685ff', 'menu' => '#3985ff']],
    ];
}

/* ------------------------------------------------------------------ */
/* Mode + switching                                                    */
/* ------------------------------------------------------------------ */
function wpdt_mode() {
    $m = get_user_meta(get_current_user_id(), 'wpdt_mode', true);
    return isset(wpdt_themes()[$m]) ? $m : 'soft';
}

function wpdt_is_firefox() {
    $ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
    return stripos($ua, 'firefox/') !== false && stripos($ua, 'seamonkey') === false;
}

function wpdt_effective() {
    $mode = wpdt_mode();
    return [$mode, wpdt_themes()[$mode]];
}

add_action('admin_init', function () {
    if (!isset($_GET['wpdt_mode'])) return;
    $mode = sanitize_key($_GET['wpdt_mode']);
    if (isset(wpdt_themes()[$mode]) && wp_verify_nonce($_GET['_wpnonce'] ?? '', 'wpdt_switch')) {
        update_user_meta(get_current_user_id(), 'wpdt_mode', $mode);
    }
    wp_safe_redirect(remove_query_arg(['wpdt_mode', '_wpnonce']));
    exit;
});

/* ------------------------------------------------------------------ */
/* Admin bar icon + dropdown                                           */
/* ------------------------------------------------------------------ */
function wpdt_icon($key) {
    $t = wpdt_themes()[$key];
    $a = 'xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:middle"';
    $dot = $t['dot'] ? "<circle cx='19' cy='5' r='3' fill='{$t['dot']}' stroke='#fff' stroke-width='1'/>" : '';
    if (!empty($t['light'])) {
        return "<svg $a><circle cx='12' cy='12' r='4'/><path d='M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4'/>$dot</svg>";
    }
    return "<svg $a><path d='M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z'/>$dot</svg>";
}

add_action('admin_bar_menu', function ($bar) {
    if (!is_admin()) return;
    $cur = wpdt_mode();
    $all = wpdt_themes();

    $bar->add_node([
        'id'     => 'wpdt',
        'parent' => 'top-secondary',
        'title'  => '<span class="wpdt-ico">' . wpdt_icon($cur) . '</span>',
        'href'   => '#',
        'meta'   => ['title' => 'Admin theme: ' . $all[$cur]['label']],
    ]);

    $last = '';
    foreach ($all as $key => $t) {
        if ($t['group'] !== $last) {
            $last = $t['group'];
            $bar->add_node([
                'id'     => 'wpdt-hd-' . sanitize_key($last),
                'parent' => 'wpdt',
                'title'  => '<span class="wpdt-hd">' . esc_html($last) . '</span>',
            ]);
        }
        $bar->add_node([
            'id'     => 'wpdt-' . $key,
            'parent' => 'wpdt',
            'title'  => '<span class="wpdt-ico">' . wpdt_icon($key) . '</span> ' . esc_html($t['label']) . ($key === $cur ? ' &#10003;' : ''),
            'href'   => wp_nonce_url(add_query_arg('wpdt_mode', $key), 'wpdt_switch'),
        ]);
    }
}, 999);

add_action('admin_head', function () {
    echo '<style id="wpdt-bar">#wpadminbar .wpdt-ico{display:inline-block;line-height:1;margin-right:4px}'
       . '#wpadminbar #wp-admin-bar-wpdt>.ab-item{display:flex;align-items:center;padding:0 10px}'
       . '#wpadminbar #wp-admin-bar-wpdt .ab-sub-wrapper .ab-item{display:flex;align-items:center;gap:6px}'
       . '#wpadminbar .wpdt-hd{font-size:10px;letter-spacing:.08em;text-transform:uppercase;opacity:.55;pointer-events:none}'
       . '#wpadminbar #wp-admin-bar-wpdt .ab-submenu{max-height:80vh;overflow-y:auto}</style>';
}, 998);

/* ------------------------------------------------------------------ */
/* Tint filter (SVG color matrix)                                      */
/* ------------------------------------------------------------------ */
function wpdt_matrix($tint) {
    [$off, $hi] = $tint;
    $rows = [];
    for ($ch = 0; $ch < 3; $ch++) {
        $cells = [0, 0, 0, 0, 0];
        $cells[$ch] = round(($hi[$ch] - $off[$ch]) / 255, 4);
        $cells[4]   = round($off[$ch] / 255, 4);
        $rows[] = implode(' ', $cells);
    }
    return implode('  ', $rows) . '  0 0 0 1 0';
}

// Inline SVG filter (used by Chrome, Edge, Safari).
add_action('in_admin_header', function () {
    [, $t] = wpdt_effective();
    if (empty($t['tint']) || wpdt_is_firefox()) return;
    echo '<svg width="0" height="0" style="position:absolute" aria-hidden="true" focusable="false">'
       . '<filter id="wpdt-tint" color-interpolation-filters="sRGB">'
       . '<feColorMatrix type="matrix" values="' . esc_attr(wpdt_matrix($t['tint'])) . '"/></filter></svg>';
});

/* ------------------------------------------------------------------ */
/* CSS                                                                 */
/* ------------------------------------------------------------------ */
function wpdt_shape_css() {
    return <<<'CSS'
.postbox,.card,.welcome-panel,.notice,.stuffbox,.plugin-card,.theme-browser .theme,.components-card,
.wp-filter,.tablenav .tablenav-pages a,.media-modal-content,.wp-pointer-content,.ui-dialog{border-radius:12px!important}
.wp-list-table,.widefat{border-radius:10px}
.wp-list-table{overflow:hidden}
.wp-core-ui .button,.wp-core-ui .button-primary,.wp-core-ui .button-secondary,.page-title-action,
input[type=text],input[type=search],input[type=email],input[type=url],input[type=password],input[type=number],
input[type=tel],input[type=date],input[type=time],select,textarea,.select2-selection,.components-button,
.components-text-control__input{border-radius:8px!important}
input[type=checkbox]{border-radius:5px!important}
.nav-tab{border-radius:8px 8px 0 0!important}
#wpadminbar .ab-sub-wrapper{border-radius:0 0 10px 10px}
CSS;
}

function wpdt_css($mode, $t) {
    if ($mode !== 'off' && !empty($t['tint']) && wpdt_is_firefox()) return wpdt_css_firefox($t);
    $css = wpdt_shape_css();
    if ($mode === 'off') return $css;

    $light = !empty($t['light']);

    if ($light) {
        // Light themes: no inversion, just re-tint between the palette's text and background colors.
        $css .= "\nhtml{filter:url(#wpdt-tint)}\n";
    } else {
        $i    = $t['i'];
        $k    = round(1 / (2 * $i - 1), 3);              // restores image contrast
        $flip = "invert({$i}) hue-rotate(180deg)" . (!empty($t['tint']) ? ' url(#wpdt-tint)' : '');
        $back = 'invert(1) hue-rotate(180deg)';
        $img  = "invert(1) hue-rotate(180deg) contrast({$k})";

        $css .= "
html{background:#fff;filter:{$flip}}
img,picture,video,canvas,iframe[src*='youtube'],iframe[src*='vimeo'],.avatar,
.attachment-preview img,.theme-screenshot img,.plugin-icon img,.wp-block-image img,
.wp-menu-image img,svg image,.emoji,.wp-color-result,.iris-picker,.iris-square,.iris-slider,
.iris-strip,.components-color-palette__item,.components-circular-option-picker__option-wrapper{filter:{$img}}
img img,picture img{filter:none}
#adminmenuwrap,#adminmenuback,#wpadminbar{filter:{$back}}
";
    }

    if (empty($t['c'])) return $css;

    return $css . wpdt_overrides($t['c'], $light);
}

function wpdt_overrides($c, $light) {
    $surfaces = <<<'CSS'
html,body.wp-admin,#wpwrap,#wpcontent,#wpbody{background:#fff!important}
.postbox,.card,.welcome-panel,.wp-list-table,.widefat,.notice,.stuffbox,.plugin-card,.theme-browser .theme,
.components-card,.wp-filter,.inline-edit-row{background:@card@!important}
CSS;

    $accent = <<<'CSS'
.wp-core-ui .button-primary{background:@btn@!important;border-color:@btn@!important;color:@btntxt@!important;box-shadow:none!important;text-shadow:none!important}
.wp-core-ui .button-primary:hover,.wp-core-ui .button-primary:focus{background:@btnh@!important;border-color:@btnh@!important;color:@btntxt@!important}
#wpbody-content a:not([class]){color:@link@}
#wpbody-content a:not([class]):hover{color:@linkh@}
input:focus,select:focus,textarea:focus,.wp-core-ui .button:focus{border-color:@focus@!important;box-shadow:0 0 0 1px @focus@!important;outline:none!important}
.nav-tab-active,.nav-tab-active:focus,.nav-tab-active:hover{border-bottom-color:@focus@!important}
input[type=checkbox]:checked,input[type=radio]:checked{border-color:@focus@!important}
#adminmenu li.current a.menu-top,#adminmenu li.wp-has-current-submenu a.wp-has-current-submenu,
#adminmenu li.wp-has-current-submenu .wp-submenu .wp-submenu-head{background:@menu@!important;color:#fff!important}
CSS;

    $menubg = <<<'CSS'
#adminmenu,#adminmenuback,#adminmenuwrap,#wpadminbar{background:@mbg@!important}
#adminmenu .wp-submenu{background:@msub@!important}
#adminmenu li.menu-top:hover,#adminmenu li.opensub>a.menu-top,#adminmenu li.menu-top>a:focus{background:@mhover@!important}
CSS;

    $tpl = ($light ? '' : $surfaces . "\n") . $accent . (isset($c['mbg']) ? "\n" . $menubg : '');
    $map = [];
    foreach ($c as $name => $val) $map['@' . $name . '@'] = $val;
    return strtr($tpl, $map);
}

/**
 * Firefox can't render an SVG color filter on the root element, so tinted themes use a
 * different technique there: a full-screen backdrop-filter inverts the page, then two
 * blend layers (multiply + screen) map it between the palette's background and text colors.
 * This is the same mapping as the SVG filter. Without backdrop-filter support it falls back
 * to a plain dark inversion (dark themes) or the default look (light themes).
 */
function wpdt_css_firefox($t) {
    [$off, $hi] = $t['tint'];
    $light = !empty($t['light']);
    $m = [];
    for ($ch = 0; $ch < 3; $ch++) $m[] = round(($hi[$ch] - $off[$ch]) / (255 - $off[$ch]) * 255);
    $mul  = 'rgb(' . implode(',', $m) . ')';
    $scr  = 'rgb(' . implode(',', $off) . ')';
    $back = 'invert(1) hue-rotate(180deg)';
    $c    = $light ? $t['c'] : ($t['cf'] ?? $t['c']);

    $media = "
img,picture,video,canvas,iframe[src*='youtube'],iframe[src*='vimeo'],.avatar,
.attachment-preview img,.theme-screenshot img,.plugin-icon img,.wp-block-image img,
.wp-menu-image img,svg image,.emoji,.wp-color-result,.iris-picker,.iris-square,.iris-slider,
.iris-strip,.components-color-palette__item,.components-circular-option-picker__option-wrapper{filter:{$back}}
img img,picture img{filter:none}
#adminmenuwrap,#adminmenuback,#wpadminbar{filter:{$back}}
";
    $layer = 'content:"";position:fixed;top:0;right:0;bottom:0;left:0;pointer-events:none;';
    $css  = wpdt_shape_css();

    $css .= "\n@supports (backdrop-filter:invert(1)){\n";
    if (!$light) $css .= $media . "html::before{{$layer}z-index:2147483645;backdrop-filter:{$back}}\n";
    $css .= "html::after{{$layer}z-index:2147483646;background:{$mul};mix-blend-mode:multiply}\n";
    $css .= "body::after{{$layer}z-index:2147483647;background:{$scr};mix-blend-mode:screen}\n";
    $css .= wpdt_overrides($c, $light) . "\n}\n";

    if (!$light) {
        $k = round(1 / (2 * 0.93 - 1), 3);
        $css .= "@supports not (backdrop-filter:invert(1)){html{background:#fff;filter:invert(0.93) hue-rotate(180deg)}"
              . "img,picture,video,canvas,.avatar{filter:invert(1) hue-rotate(180deg) contrast({$k})}"
              . "#adminmenuwrap,#adminmenuback,#wpadminbar{filter:{$back}}}\n";
    }
    return $css;
}

add_action('admin_head', function () {
    [$mode, $t] = wpdt_effective();
    echo '<style id="wpdt-theme-' . esc_attr($mode) . '">' . wpdt_css($mode, $t) . '</style>';
}, 999);

// Block editor canvas (iframe): keep media natural in the inverted dark themes.
add_filter('block_editor_settings_all', function ($settings) {
    [, $t] = wpdt_effective();
    if (empty($t['i'])) return $settings;
    $k = (!empty($t['tint']) && wpdt_is_firefox()) ? 1 : round(1 / (2 * $t['i'] - 1), 3);
    $settings['styles'][] = [
        'css' => "img,video,picture,canvas,.wp-block-cover__image-background{filter:invert(1) hue-rotate(180deg) contrast({$k})}",
    ];
    return $settings;
}, 999);