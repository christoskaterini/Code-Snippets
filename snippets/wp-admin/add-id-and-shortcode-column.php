/**
 * Title: Add ID and Shortcode Column
 * Author: Christos Kanotidis
 * Version: 1.0
 * Usage: Add ID and Shortcode column to posts, pages, and media
 */

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * 1. Configuration: Both columns set to high order numbers (998, 999)
 */
function wph_get_stealth_config() {
    return [
        'wph_col_id' => [
            'label' => 'ID',
            'width' => '5%',
            'order' => 998,
        ],
        'wph_col_shortcode' => [
            'label' => 'Shortcode',
            'width' => '150px',
            'order' => 999,
        ],
    ];
}

/**
 * 2. Column Injection & Sorting (High Priority 999 to stay at the end)
 */
$post_types = ['posts', 'pages', 'media'];
foreach ( $post_types as $type ) {
    add_filter( "manage_{$type}_columns", 'wph_sort_stealth_columns', 999 );
}

function wph_sort_stealth_columns( $columns ) {
    $config = wph_get_stealth_config();
    $temp = [];

    // Map existing columns to standard weights
    foreach ( $columns as $key => $label ) {
        $temp[$key] = [ 'label' => $label, 'weight' => 100 ];
    }

    // Force specific positions for standard elements if needed
    if ( isset( $temp['cb'] ) ) $temp['cb']['weight'] = 0;

    // Merge our custom columns with high weights to push them to the end
    foreach ( $config as $key => $data ) {
        $temp[$key] = [ 'label' => $data['label'], 'weight' => $data['order'] ];
    }

    // Sort by weight
    uasort( $temp, function( $a, $b ) { return $a['weight'] <=> $b['weight']; } );

    $final = [];
    foreach ( $temp as $key => $data ) { $final[$key] = $data['label']; }
    return $final;
}

/**
 * 3. Data Population
 */
add_action( 'manage_posts_custom_column', 'wph_render_stealth_content', 10, 2 );
add_action( 'manage_pages_custom_column', 'wph_render_stealth_content', 10, 2 );
add_action( 'manage_media_custom_column', 'wph_render_stealth_content', 10, 2 );

function wph_render_stealth_content( $column_name, $post_id ) {
    if ( $column_name === 'wph_col_id' ) {
        echo '<code style="color:#666;">' . intval( $post_id ) . '</code>';
    }

    if ( $column_name === 'wph_col_shortcode' ) {
        $type = get_post_type( $post_id );
        $val = esc_attr( "[{$type} id=\"{$post_id}\"]" );
        echo "<input type='text' readonly value='{$val}' onclick='this.select();' style='width:100%; font-size:10px; border:none; background:#f0f0f1; padding:2px;' />";
    }
}

/**
 * 4. CSS for Widths
 */
add_action( 'admin_head', function() {
    $config = wph_get_stealth_config();
    echo '<style>';
    foreach ( $config as $id => $data ) {
        printf( '.column-%s { width: %s !important; } ', $id, $data['width'] );
    }
    echo '</style>';
});

/**
 * 5. Default Unchecked (Hidden) in Screen Options
 */
add_filter( 'default_hidden_columns', function( $hidden, $screen ) {
    $custom_ids = array_keys( wph_get_stealth_config() );
    // Add our IDs to the hidden array by default
    return array_unique( array_merge( $hidden, $custom_ids ) );
}, 10, 2 );
