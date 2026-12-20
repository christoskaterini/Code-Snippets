<?php
/**
 * Title: Free Shipping Notice
 * Author: Christos Kanotidis
 * Version: 1.5
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// ===============
// SETTINGS
// ===============

add_filter( 'woocommerce_get_sections_shipping', 'fsn_add_section' );
function fsn_add_section( $sections ) {
    $sections['free_shipping_notice'] = __( 'Free Shipping Notice', 'woocommerce' );
    return $sections;
}

add_filter( 'woocommerce_get_settings_shipping', 'fsn_add_settings', 10, 2 );
function fsn_add_settings( $settings, $current_section ) {
    if ( 'free_shipping_notice' !== $current_section ) {
        return $settings;
    }

    add_action( 'admin_footer', 'fsn_admin_ui' );

    $settings = array(

        // ── SHORTCODE ─────────────────────────────────────────────────────────
        array(
            'title' => __( '📌 Shortcode', 'woocommerce' ),
            'type'  => 'title',
            'desc'  => '
                <div style="background:#f0f6fc;border:1px solid #c3d9ef;border-radius:6px;padding:14px 18px;">
                    <strong style="font-size:14px;">Place this shortcode anywhere on your site:</strong><br><br>
                    <code style="font-size:14px;background:#fff;padding:6px 14px;border-radius:4px;border:1px solid #ddd;display:inline-block;letter-spacing:.5px;">[free_shipping_notice]</code>
                    <p style="margin:10px 0 0;color:#666;font-size:12px;">Works in page builders, theme template files, widget areas, or anywhere shortcodes are supported. Place it inside your own container to control the surrounding background and spacing.</p>
                </div>',
            'id' => 'fsn_sc',
        ),
        array( 'type' => 'sectionend', 'id' => 'fsn_sc' ),

        // ── CONTENT ───────────────────────────────────────────────────────────
        array(
            'title' => __( '✏️ Content', 'woocommerce' ),
            'type'  => 'title',
            'desc'  => __( 'Notice text and button.', 'woocommerce' ),
            'id'    => 'fsn_content',
        ),
        array(
            'title'   => __( 'Notice Text', 'woocommerce' ),
            'desc'    => __( 'Use <code>%s</code> as placeholder for the remaining amount.', 'woocommerce' ),
            'id'      => 'fsn_text',
            'default' => __( 'Χρειάζεστε %s επιπλέον για δωρεάν αποστολή!', 'woocommerce' ),
            'type'    => 'text',
            'css'     => 'width:420px;',
        ),
        array(
            'title'   => __( 'Button Label', 'woocommerce' ),
            'id'      => 'fsn_btn_label',
            'default' => __( 'Συνέχεια αγορών', 'woocommerce' ),
            'type'    => 'text',
            'css'     => 'width:220px;',
        ),
        array(
            'title'   => __( 'Button URL', 'woocommerce' ),
            'id'      => 'fsn_btn_url',
            'default' => wc_get_page_permalink( 'shop' ),
            'type'    => 'text',
            'css'     => 'width:420px;',
        ),
        array( 'type' => 'sectionend', 'id' => 'fsn_content' ),

        // ── LAYOUT ────────────────────────────────────────────────────────────
        array(
            'title' => __( '↔️ Layout', 'woocommerce' ),
            'type'  => 'title',
            'desc'  => __( 'Alignment and width.', 'woocommerce' ),
            'id'    => 'fsn_layout',
        ),
        array(
            'title'   => __( 'Text Alignment', 'woocommerce' ),
            'id'      => 'fsn_text_align',
            'default' => 'center',
            'type'    => 'select',
            'options' => array(
                'left'   => __( 'Left',   'woocommerce' ),
                'center' => __( 'Center', 'woocommerce' ),
                'right'  => __( 'Right',  'woocommerce' ),
            ),
            'css' => 'width:120px;',
        ),
        array(
            'title'   => __( 'Button Alignment', 'woocommerce' ),
            'id'      => 'fsn_btn_align',
            'default' => 'center',
            'type'    => 'select',
            'options' => array(
                'left'   => __( 'Left',   'woocommerce' ),
                'center' => __( 'Center', 'woocommerce' ),
                'right'  => __( 'Right',  'woocommerce' ),
            ),
            'css' => 'width:120px;',
        ),
        array(
            'title'   => __( 'Banner Width', 'woocommerce' ),
            'desc'    => __( 'e.g. <code>100%</code> &nbsp; <code>1366px</code> &nbsp; <code>800px</code>', 'woocommerce' ),
            'id'      => 'fsn_width',
            'default' => '100%',
            'type'    => 'text',
            'css'     => 'width:100px;',
        ),
        array( 'type' => 'sectionend', 'id' => 'fsn_layout' ),

        // ── BANNER ────────────────────────────────────────────────────────────
        array(
            'title' => __( '🎨 Banner', 'woocommerce' ),
            'type'  => 'title',
            'desc'  => __( 'Appearance of the visible notice box.', 'woocommerce' ),
            'id'    => 'fsn_banner',
        ),
        array(
            'title'   => __( 'Background Color', 'woocommerce' ),
            'id'      => 'fsn_banner_bg',
            'default' => '#f0f8ff',
            'type'    => 'color',
        ),
        array(
            'title'   => __( 'Text Color', 'woocommerce' ),
            'id'      => 'fsn_banner_color',
            'default' => '#333333',
            'type'    => 'color',
        ),
        array(
            'title'   => __( 'Border Color', 'woocommerce' ),
            'id'      => 'fsn_border_color',
            'default' => '#b0e0e6',
            'type'    => 'color',
        ),
        array(
            'title'   => __( 'Border Width', 'woocommerce' ),
            'desc'    => __( 'e.g. <code>1px</code>', 'woocommerce' ),
            'id'      => 'fsn_border_width',
            'default' => '1px',
            'type'    => 'text',
            'css'     => 'width:70px;',
        ),
        array(
            'title'   => __( 'Border Radius', 'woocommerce' ),
            'desc'    => __( 'e.g. <code>5px</code>', 'woocommerce' ),
            'id'      => 'fsn_border_radius',
            'default' => '5px',
            'type'    => 'text',
            'css'     => 'width:70px;',
        ),
        // Banner padding — uses custom HTML type rendered by fsn_admin_ui
        array(
            'type' => 'fsn_quad',
            'id'   => 'fsn_banner_p',
            'title' => __( 'Padding', 'woocommerce' ),
            'ids'  => array( 'fsn_banner_pt', 'fsn_banner_pr', 'fsn_banner_pb', 'fsn_banner_pl' ),
            'defaults' => array( '15px', '15px', '15px', '15px' ),
        ),
        array( 'type' => 'sectionend', 'id' => 'fsn_banner' ),

        // ── BUTTON ────────────────────────────────────────────────────────────
        array(
            'title' => __( '🔘 Button', 'woocommerce' ),
            'type'  => 'title',
            'desc'  => __( 'CTA button appearance.', 'woocommerce' ),
            'id'    => 'fsn_button',
        ),
        array(
            'title'   => __( 'Background Color', 'woocommerce' ),
            'id'      => 'fsn_btn_bg',
            'default' => '#4CAF50',
            'type'    => 'color',
        ),
        array(
            'title'   => __( 'Text Color', 'woocommerce' ),
            'id'      => 'fsn_btn_color',
            'default' => '#ffffff',
            'type'    => 'color',
        ),
        array(
            'title'   => __( 'Border Radius', 'woocommerce' ),
            'desc'    => __( 'e.g. <code>4px</code>', 'woocommerce' ),
            'id'      => 'fsn_btn_radius',
            'default' => '4px',
            'type'    => 'text',
            'css'     => 'width:70px;',
        ),
        // Button padding
        array(
            'type'  => 'fsn_quad',
            'id'    => 'fsn_btn_p',
            'title' => __( 'Padding', 'woocommerce' ),
            'ids'   => array( 'fsn_btn_pt', 'fsn_btn_pr', 'fsn_btn_pb', 'fsn_btn_pl' ),
            'defaults' => array( '10px', '20px', '10px', '20px' ),
        ),
        array( 'type' => 'sectionend', 'id' => 'fsn_button' ),

    );

    return $settings;
}

// ================================
// CUSTOM SETTING TYPE: fsn_quad
// Renders 4 inline inputs (Top / Right / Bottom / Left) as one table row
// ================================

// Tell WooCommerce how to output our custom type
add_action( 'woocommerce_admin_field_fsn_quad', 'fsn_render_quad_field' );
function fsn_render_quad_field( $field ) {
    $ids      = $field['ids'];
    $defaults = $field['defaults'];
    $labels   = array( 'Top', 'Right', 'Bottom', 'Left' );
    ?>
    <tr valign="top">
        <th scope="row" class="titledesc">
            <label><?php echo esc_html( $field['title'] ); ?></label>
        </th>
        <td class="forminp">
            <div style="display:inline-flex;gap:16px;align-items:flex-end;">
                <?php foreach ( $ids as $i => $id ) :
                    $val = get_option( $id, $defaults[ $i ] );
                ?>
                <div style="display:flex;flex-direction:column;align-items:center;gap:4px;">
                    <span style="font-size:11px;color:#888;"><?php echo $labels[ $i ]; ?></span>
                    <input
                        type="text"
                        name="<?php echo esc_attr( $id ); ?>"
                        id="<?php echo esc_attr( $id ); ?>"
                        value="<?php echo esc_attr( $val ); ?>"
                        style="width:65px;text-align:center;"
                    />
                </div>
                <?php endforeach; ?>
            </div>
        </td>
    </tr>
    <?php
}

// Tell WooCommerce how to SAVE our custom type
add_action( 'woocommerce_update_options_shipping_free_shipping_notice', 'fsn_save_quad_fields' );
function fsn_save_quad_fields() {
    $all_quad_ids = array(
        'fsn_banner_pt', 'fsn_banner_pr', 'fsn_banner_pb', 'fsn_banner_pl',
        'fsn_btn_pt',    'fsn_btn_pr',    'fsn_btn_pb',    'fsn_btn_pl',
    );
    foreach ( $all_quad_ids as $id ) {
        if ( isset( $_POST[ $id ] ) ) {
            update_option( $id, sanitize_text_field( wp_unslash( $_POST[ $id ] ) ) );
        }
    }
}

// =======================================================
// ADMIN UI tweaks (minimal — just section title styling)
// =======================================================

function fsn_admin_ui() {
    ?>
    <style>
        #free_shipping_notice .wc-settings-sub-title {
            border-bottom: 2px solid #2271b1;
            padding-bottom: 6px;
            margin-top: 24px;
        }
    </style>
    <?php
}

// =============================================================================
// RENDER
// =============================================================================

function fsn_get_html() {
    if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
        return '';
    }

    // Find free shipping threshold
    $threshold = 0;
    foreach ( WC_Shipping_Zones::get_zones() as $zone ) {
        foreach ( $zone['shipping_methods'] as $method ) {
            if ( 'free_shipping' === $method->id
                && 'yes' === $method->enabled
                && ! empty( $method->min_amount ) ) {
                $threshold = (float) $method->min_amount;
                break 2;
            }
        }
    }

    if ( empty( $threshold ) ) {
        return '';
    }

    $cart_total = (float) WC()->cart->get_displayed_subtotal();
    if ( $cart_total >= $threshold ) {
        return '';
    }

    $amount_left = $threshold - $cart_total;

    // ── Read all settings ─────────────────────────────────────────────────────
    $notice_text  = sprintf(
        get_option( 'fsn_text', __( 'Χρειάζεστε %s επιπλέον για δωρεάν αποστολή!', 'woocommerce' ) ),
        wc_price( $amount_left )
    );
    $btn_label    = get_option( 'fsn_btn_label', __( 'Συνέχεια αγορών', 'woocommerce' ) );
    $btn_url      = get_option( 'fsn_btn_url',   wc_get_page_permalink( 'shop' ) );

    $text_align   = get_option( 'fsn_text_align', 'center' );
    $btn_align    = get_option( 'fsn_btn_align',  'center' );
    $width        = get_option( 'fsn_width',      '100%' );

    $justify_map  = array( 'left' => 'flex-start', 'center' => 'center', 'right' => 'flex-end' );
    $btn_justify  = $justify_map[ $btn_align ] ?? 'center';

    $banner_bg    = get_option( 'fsn_banner_bg',     '#f0f8ff' );
    $banner_color = get_option( 'fsn_banner_color',  '#333333' );
    $border_color = get_option( 'fsn_border_color',  '#b0e0e6' );
    $border_width = get_option( 'fsn_border_width',  '1px' );
    $border_rad   = get_option( 'fsn_border_radius', '5px' );
    $banner_pt    = get_option( 'fsn_banner_pt',     '15px' );
    $banner_pr    = get_option( 'fsn_banner_pr',     '20px' );
    $banner_pb    = get_option( 'fsn_banner_pb',     '15px' );
    $banner_pl    = get_option( 'fsn_banner_pl',     '20px' );

    $btn_bg       = get_option( 'fsn_btn_bg',     '#4CAF50' );
    $btn_color    = get_option( 'fsn_btn_color',  '#ffffff' );
    $btn_radius   = get_option( 'fsn_btn_radius', '4px' );
    $btn_pt       = get_option( 'fsn_btn_pt',     '10px' );
    $btn_pr       = get_option( 'fsn_btn_pr',     '20px' );
    $btn_pb       = get_option( 'fsn_btn_pb',     '10px' );
    $btn_pl       = get_option( 'fsn_btn_pl',     '20px' );

    ob_start();
    ?>
    <div class="fsn-banner" style="
        width:            <?php echo esc_attr( $width ); ?>;
        background-color: <?php echo esc_attr( $banner_bg ); ?>;
        color:            <?php echo esc_attr( $banner_color ); ?>;
        border:           <?php echo esc_attr( $border_width ); ?> solid <?php echo esc_attr( $border_color ); ?>;
        border-radius:    <?php echo esc_attr( $border_rad ); ?>;
        padding:          <?php echo esc_attr( "$banner_pt $banner_pr $banner_pb $banner_pl" ); ?>;
        text-align:       <?php echo esc_attr( $text_align ); ?>;
        box-sizing:       border-box;
    ">
        <p style="margin:0 0 10px;"><?php echo $notice_text; ?></p>
        <div style="display:flex;justify-content:<?php echo esc_attr( $btn_justify ); ?>;">
            <a href="<?php echo esc_url( $btn_url ); ?>" class="button" style="
                background-color: <?php echo esc_attr( $btn_bg ); ?>;
                color:            <?php echo esc_attr( $btn_color ); ?>;
                border-radius:    <?php echo esc_attr( $btn_radius ); ?>;
                padding:          <?php echo esc_attr( "$btn_pt $btn_pr $btn_pb $btn_pl" ); ?>;
                text-decoration:  none;
                display:          inline-block;
            "><?php echo esc_html( $btn_label ); ?></a>
        </div>
    </div>
    <?php
    return ob_get_clean();
}

// =============================================================================
// SHORTCODE  [free_shipping_notice]
// =============================================================================

add_shortcode( 'free_shipping_notice', function() {
    return fsn_get_html();
} );
