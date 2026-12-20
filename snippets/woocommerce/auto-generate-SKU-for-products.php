<?php
/**
 * Title: Auto Generate SKU for Products
 * Author: Christos Kanotidis
 * Version: 1.0
 * Usage: Auto-generates SKUs for new products and variations
 */

// Add SKU Settings tab under WooCommerce > Settings > Products
add_filter('woocommerce_get_sections_products', 'add_sku_settings_section');
function add_sku_settings_section($sections) {
    $sections['sku_settings'] = __('SKU Settings', 'woocommerce');
    return $sections;
}

// Add settings to the SKU Settings section
add_filter('woocommerce_get_settings_products', 'add_sku_settings', 10, 2);
function add_sku_settings($settings, $current_section) {
    if ($current_section === 'sku_settings') {
        $settings = array(
            array(
                'title' => __('SKU Settings', 'woocommerce'),
                'type'  => 'title',
                'desc'  => __('Configure auto-generation of SKUs for products and variations.', 'woocommerce'),
                'id'    => 'wc_sku_settings_section_title',
            ),
            array(
                'title'   => __('Enable Auto SKU Generation', 'woocommerce'),
                'desc'    => __('Enable this to auto-generate SKUs for new products and variations.', 'woocommerce'),
                'id'      => 'wc_sku_settings_enable',
                'default' => 'yes',
                'type'    => 'checkbox',
            ),
            array(
                'title'   => __('Starting Product SKU', 'woocommerce'),
                'desc'    => __('Set the starting SKU number for new products.', 'woocommerce'),
                'id'      => 'wc_sku_settings_starting_sku',
                'default' => '1001',
                'type'    => 'number',
            ),
            array(
                'title'   => __('Starting Variation SKU', 'woocommerce'),
                'desc'    => __('Set the starting suffix for variation SKUs (e.g., ".01").', 'woocommerce'),
                'id'      => 'wc_sku_settings_variation_suffix',
                'default' => '.01',
                'type'    => 'text',
            ),
            array(
                'type' => 'sectionend',
                'id'   => 'wc_sku_settings_section_end',
            ),
        );
    }
    return $settings;
}

// Auto-generate SKUs for new products
add_action('woocommerce_admin_process_product_object', 'auto_generate_product_sku');
function auto_generate_product_sku($product) {
    // Only run for new products and if auto SKU generation is enabled
    if (!$product->get_id() || get_option('wc_sku_settings_enable') !== 'yes') {
        return;
    }

    // Skip if the product already has an SKU
    if ($product->get_sku()) {
        return;
    }

    // Get the starting SKU from settings
    $starting_sku = get_option('wc_sku_settings_starting_sku', 1001);

    // Find the next available SKU
    $new_sku = find_next_available_sku($starting_sku);

    // Update the product SKU
    $product->set_sku($new_sku);
}

// Find the next available SKU
function find_next_available_sku($starting_sku) {
    global $wpdb;

    // Get all numeric SKUs from the database
    $skus = $wpdb->get_col("
        SELECT meta_value
        FROM {$wpdb->postmeta}
        WHERE meta_key = '_sku'
          AND meta_value REGEXP '^[0-9]+$' -- Ensure only numeric SKUs are considered
    ");

    // If no SKUs exist, use the starting SKU
    if (empty($skus)) {
        return $starting_sku;
    }

    // Convert SKUs to integers and sort them
    $skus = array_map('intval', $skus);
    sort($skus);

    // Find the next available SKU
    $next_sku = $starting_sku;
    foreach ($skus as $sku) {
        if ($sku == $next_sku) {
            $next_sku++;
        } elseif ($sku > $next_sku) {
            break;
        }
    }

    return $next_sku;
}

// Auto-generate SKUs for new variations
add_action('woocommerce_create_product_variation', 'auto_generate_variation_sku', 10, 2);
function auto_generate_variation_sku($variation_id, $i) {
    if (get_option('wc_sku_settings_enable', 'yes') !== 'yes') {
        return;
    }

    // Get the parent product SKU
    $parent_id = wp_get_post_parent_id($variation_id);
    $parent_sku = get_post_meta($parent_id, '_sku', true);

    // Get the variation suffix from settings
    $variation_suffix = get_option('wc_sku_settings_variation_suffix', '.01');

    // Generate the variation SKU
    $variation_sku = $parent_sku . '.' . str_pad($i, 2, '0', STR_PAD_LEFT);

    // Update the variation SKU
    update_post_meta($variation_id, '_sku', $variation_sku);
}

// Ensure variations are numbered sequentially
add_action('woocommerce_before_product_object_save', 'update_variation_skus', 10, 2);
function update_variation_skus($product, $data_store) {
    if ($product->is_type('variable') && get_option('wc_sku_settings_enable') === 'yes') {
        $variations = $product->get_children();
        $parent_sku = $product->get_sku();

        foreach ($variations as $index => $variation_id) {
            $variation_sku = $parent_sku . '.' . str_pad($index + 1, 2, '0', STR_PAD_LEFT);
            update_post_meta($variation_id, '_sku', $variation_sku);
        }
    }
}

// Add a read-only SKU display field in the product edit page
add_action('woocommerce_product_options_sku', 'add_sku_display_field');
function add_sku_display_field() {
    global $post;

    // Get the product SKU
    $sku = get_post_meta($post->ID, '_sku', true);

    // If the product is new and doesn't have an SKU yet, generate a preview SKU
    if (empty($sku)) {
        $starting_sku = get_option('wc_sku_settings_starting_sku', 1001);

        // Find the next available SKU
        $sku = find_next_available_sku($starting_sku);
    }

    // Add a read-only field to display the SKU
    woocommerce_wp_text_input(array(
        'id'          => 'display_sku',
        'label'       => __('Generated SKU', 'woocommerce'),
        'value'       => $sku,
        'custom_attributes' => array('readonly' => 'readonly'),
    ));
}
