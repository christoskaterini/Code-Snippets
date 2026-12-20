<?php
/**
 * Title: Convert Images to WebP/AVIF Format
 * Author: Christos Kanotidis
 * Version: 2.0
 *
 * Features:
 * - Three conversion modes: WebP only, AVIF only, or Both formats
 * - Converts all image sizes (thumbnails, medium, large, etc.)
 * - Browser-based format serving when both formats are created
 * - Bulk conversion for existing images with optimized performance
 * - Cached AVIF support detection
 * - Admin settings page with tabs
 * - Progress tracking for bulk operations
 * - Enhanced error handling and logging
 *
 * Usage Instructions:
 * - Add this snippet in Fluent Snippets plugin
 * - Configure settings at Settings → Image Converter
 * - Bulk convert existing images in the Bulk Convert tab
 */

// Security: Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Constants
define( 'WPTURBO_VERSION', '2.0' );
define( 'WPTURBO_BATCH_SIZE', 5 );
define( 'WPTURBO_CACHE_DURATION', WEEK_IN_SECONDS );
define( 'WPTURBO_DEFAULT_QUALITY', 85 );
define( 'WPTURBO_MIN_QUALITY', 1 );
define( 'WPTURBO_MAX_QUALITY', 100 );
define( 'WPTURBO_MAX_IMAGE_SIZE', 50 * 1024 * 1024 ); // 50MB

// Add WebP and AVIF MIME types
add_filter( 'mime_types', 'wpturbo_add_modern_mime_types' );
function wpturbo_add_modern_mime_types( $mimes ) {
    $mimes['webp'] = 'image/webp';
    $mimes['avif'] = 'image/avif';
    return $mimes;
}

// Make WebP and AVIF displayable
add_filter( 'file_is_displayable_image', 'wpturbo_modern_is_displayable', 10, 2 );
function wpturbo_modern_is_displayable( $result, $path ) {
    if ( $result === false ) {
        if ( ! file_exists( $path ) ) {
            return false;
        }

        $info = getimagesize( $path );
        if ( $info !== false && isset( $info['mime'] ) && in_array( $info['mime'], array( 'image/webp', 'image/avif' ), true ) ) {
            $result = true;
        }
    }
    return $result;
}

// Main conversion function on upload
add_filter( 'wp_handle_upload', 'wpturbo_handle_upload_convert_image' );
function wpturbo_handle_upload_convert_image( $upload ) {
    $allowed_types = array( 'image/jpeg', 'image/png', 'image/gif' );

    if ( ! in_array( $upload['type'], $allowed_types ) ) {
        return $upload;
    }

    $file_path = $upload['file'];

    // Check for required image processing capabilities
    if ( ! wpturbo_has_image_support() ) {
        wpturbo_log( 'Image upload skipped: No GD or Imagick support available' );
        return $upload;
    }

    // Check file size limit
    if ( filesize( $file_path ) > WPTURBO_MAX_IMAGE_SIZE ) {
        wpturbo_log( 'Image upload skipped: File exceeds maximum size limit (' . size_format( WPTURBO_MAX_IMAGE_SIZE ) . ')' );
        return $upload;
    }

    // Get settings
    $conversion_mode = get_option( 'wpturbo_conversion_mode', 'webp' );
    $quality = absint( get_option( 'wpturbo_quality', WPTURBO_DEFAULT_QUALITY ) );
    $keep_original = (bool) get_option( 'wpturbo_keep_original', false );
    $primary_format = sanitize_text_field( get_option( 'wpturbo_primary_format', 'smallest' ) );

    $created_formats = array();
    $original_size = filesize( $file_path );

    // Create formats based on mode
    if ( $conversion_mode === 'webp' || $conversion_mode === 'both' ) {
        $webp = wpturbo_convert_image( $file_path, 'webp', $quality );
        if ( $webp && file_exists( $webp['path'] ) ) {
            $created_formats['webp'] = array(
                'path' => $webp['path'],
                'size' => filesize( $webp['path'] ),
                'mime' => $webp['mime']
            );
        }
    }

    if ( $conversion_mode === 'avif' || $conversion_mode === 'both' ) {
        $avif = wpturbo_convert_image( $file_path, 'avif', $quality );
        if ( $avif && file_exists( $avif['path'] ) ) {
            $created_formats['avif'] = array(
                'path' => $avif['path'],
                'size' => filesize( $avif['path'] ),
                'mime' => $avif['mime']
            );
        }
    }

    // If no formats were created successfully, return original
    if ( empty( $created_formats ) ) {
        return $upload;
    }

    // Determine primary format using helper function
    $primary_data = wpturbo_determine_primary_format( $file_path, $upload['type'], $original_size, $created_formats, $primary_format );
    $primary_path = $primary_data['path'];
    $primary_mime = $primary_data['mime'];
    $primary_size = $primary_data['size'];

    // Update upload info
    $upload['file'] = $primary_path;
    $upload['url'] = str_replace( basename( $upload['url'] ), basename( $primary_path ), $upload['url'] );
    $upload['type'] = $primary_mime;

    // Store alternative formats for browser detection
    $upload['wpturbo_alternatives'] = $created_formats;
    $upload['wpturbo_original'] = $file_path;
    $upload['wpturbo_primary'] = $primary_path;

    // Delete original if needed and it's not the primary or being kept
    if ( ! $keep_original && $primary_path !== $file_path ) {
        if ( ! wpturbo_safe_delete_file( $file_path ) ) {
            wpturbo_log( 'Failed to delete original file: ' . $file_path );
        }
    }

    return $upload;
}

// IMPROVEMENT: Hook into wp_generate_attachment_metadata to convert all sub-sizes
add_filter( 'wp_generate_attachment_metadata', 'wpturbo_generate_subsizes', 10, 2 );
function wpturbo_generate_subsizes( $metadata, $attachment_id ) {
    $conversion_mode = get_option( 'wpturbo_conversion_mode', 'webp' );

    // Only proceed if we're converting images
    if ( $conversion_mode === 'none' || ! in_array( $conversion_mode, array( 'webp', 'avif', 'both' ) ) ) {
        return $metadata;
    }

    $file_path = get_attached_file( $attachment_id );

    if ( ! $file_path || ! file_exists( $file_path ) ) {
        return $metadata;
    }

    $quality = absint( get_option( 'wpturbo_quality', WPTURBO_DEFAULT_QUALITY ) );
    $upload_dir = wp_upload_dir();
    $base_dir = dirname( $file_path );

    // Convert all sub-sizes (thumbnails, medium, large, etc.)
    if ( isset( $metadata['sizes'] ) && is_array( $metadata['sizes'] ) ) {
        foreach ( $metadata['sizes'] as $size_name => $size_data ) {
            if ( ! isset( $size_data['file'] ) ) {
                continue;
            }

            $size_file = $base_dir . '/' . $size_data['file'];

            if ( ! file_exists( $size_file ) ) {
                continue;
            }

            // Create WebP version of this size
            if ( $conversion_mode === 'webp' || $conversion_mode === 'both' ) {
                wpturbo_convert_image( $size_file, 'webp', $quality );
            }

            // Create AVIF version of this size
            if ( $conversion_mode === 'avif' || $conversion_mode === 'both' ) {
                wpturbo_convert_image( $size_file, 'avif', $quality );
            }
        }
    }

    return $metadata;
}

// Store alternative formats as attachment metadata
add_filter( 'wp_update_attachment_metadata', 'wpturbo_store_alternative_formats', 10, 2 );
function wpturbo_store_alternative_formats( $data, $attachment_id ) {
    $file_path = get_attached_file( $attachment_id );
    $file_info = pathinfo( $file_path );
    $dir = $file_info['dirname'];
    $filename = $file_info['filename'];

    // Look for alternative format files
    $webp_path = $dir . '/' . $filename . '.webp';
    $avif_path = $dir . '/' . $filename . '.avif';
    $jpg_path = $dir . '/' . $filename . '.jpg';
    $jpeg_path = $dir . '/' . $filename . '.jpeg';
    $png_path = $dir . '/' . $filename . '.png';
    $gif_path = $dir . '/' . $filename . '.gif';

    $alternative_formats = array();

    // Check for WebP
    if ( file_exists( $webp_path ) && $webp_path !== $file_path ) {
        $alternative_formats['webp'] = array(
            'path' => $webp_path,
            'size' => filesize( $webp_path )
        );
    }

    // Check for AVIF
    if ( file_exists( $avif_path ) && $avif_path !== $file_path ) {
        $alternative_formats['avif'] = array(
            'path' => $avif_path,
            'size' => filesize( $avif_path )
        );
    }

    // Check for original formats
    $current_ext = strtolower( $file_info['extension'] );

    if ( $current_ext !== 'jpg' && file_exists( $jpg_path ) ) {
        $alternative_formats['original'] = array(
            'path' => $jpg_path,
            'size' => filesize( $jpg_path )
        );
    } elseif ( $current_ext !== 'jpeg' && file_exists( $jpeg_path ) ) {
        $alternative_formats['original'] = array(
            'path' => $jpeg_path,
            'size' => filesize( $jpeg_path )
        );
    } elseif ( $current_ext !== 'png' && file_exists( $png_path ) ) {
        $alternative_formats['original'] = array(
            'path' => $png_path,
            'size' => filesize( $png_path )
        );
    } elseif ( $current_ext !== 'gif' && file_exists( $gif_path ) ) {
        $alternative_formats['original'] = array(
            'path' => $gif_path,
            'size' => filesize( $gif_path )
        );
    }

    if ( ! empty( $alternative_formats ) ) {
        $data['wpturbo_alternatives'] = $alternative_formats;
    }

    return $data;
}

// Serve the best format based on browser support
add_filter( 'wp_get_attachment_url', 'wpturbo_serve_best_format', 10, 2 );
add_filter( 'wp_get_attachment_image_src', 'wpturbo_serve_best_format_src', 10, 4 );

function wpturbo_serve_best_format( $url, $attachment_id ) {
    if ( ! get_option( 'wpturbo_browser_detection', true ) ) {
        return $url;
    }

    // Get the file name from URL
    $file_name = basename( $url );
    $file_info = pathinfo( $file_name );

    // Get upload directory
    $upload_dir = wp_upload_dir();
    $base_url = $upload_dir['baseurl'];

    // Construct the directory path
    $relative_path = str_replace( $base_url, '', dirname( $url ) );
    $dir_path = $upload_dir['basedir'] . $relative_path;

    // Check for alternative formats
    $webp_path = $dir_path . '/' . $file_info['filename'] . '.webp';
    $avif_path = $dir_path . '/' . $file_info['filename'] . '.avif';

    $accept_header = isset( $_SERVER['HTTP_ACCEPT'] ) ? $_SERVER['HTTP_ACCEPT'] : '';

    // Check browser support (AVIF has priority over WebP)
    if ( strpos( $accept_header, 'image/avif' ) !== false && file_exists( $avif_path ) ) {
        return dirname( $url ) . '/' . $file_info['filename'] . '.avif';
    } elseif ( strpos( $accept_header, 'image/webp' ) !== false && file_exists( $webp_path ) ) {
        return dirname( $url ) . '/' . $file_info['filename'] . '.webp';
    }

    return $url;
}

function wpturbo_serve_best_format_src( $image, $attachment_id, $size, $icon ) {
    if ( ! get_option( 'wpturbo_browser_detection', true ) || ! $image ) {
        return $image;
    }

    if ( isset( $image[0] ) ) {
        $image[0] = wpturbo_serve_best_format( $image[0], $attachment_id );
    }

    return $image;
}

/**
 * Core conversion function
 *
 * @param string $file_path Path to the image file
 * @param string $format Target format ('webp' or 'avif')
 * @param int $quality Quality setting (1-100)
 * @return array|false Array with conversion info or false on failure
 */
function wpturbo_convert_image( $file_path, $format = 'webp', $quality = WPTURBO_DEFAULT_QUALITY ) {
    if ( ! file_exists( $file_path ) ) {
        wpturbo_log( 'Conversion failed: File does not exist - ' . $file_path );
        return false;
    }

    // Validate quality
    $quality = max( WPTURBO_MIN_QUALITY, min( WPTURBO_MAX_QUALITY, absint( $quality ) ) );

    $extension = '.webp';
    $mime_type = 'image/webp';

    if ( $format === 'avif' ) {
        if ( ! wpturbo_check_avif_support() ) {
            return false;
        }
        $extension = '.avif';
        $mime_type = 'image/avif';
    }

    $image_editor = wp_get_image_editor( $file_path );

    if ( is_wp_error( $image_editor ) ) {
        wpturbo_log( 'Image editor error for ' . basename( $file_path ) . ': ' . $image_editor->get_error_message() );
        return false;
    }

    $file_info = pathinfo( $file_path );
    $new_file_path = $file_info['dirname'] . '/' . $file_info['filename'] . $extension;

    $image_editor->set_quality( $quality );
    $saved_image = $image_editor->save( $new_file_path, $mime_type );

    if ( is_wp_error( $saved_image ) ) {
        wpturbo_log( 'Image conversion to ' . $format . ' failed for ' . basename( $file_path ) . ': ' . $saved_image->get_error_message() );
        return false;
    }

    // Verify the file was actually created
    if ( ! file_exists( $new_file_path ) ) {
        wpturbo_log( 'Conversion reported success but file does not exist: ' . $new_file_path );
        return false;
    }

    return array(
        'path' => $saved_image['path'],
        'mime' => $mime_type,
        'extension' => $extension
    );
}

/**
 * Check AVIF support with caching
 *
 * @return bool True if AVIF is supported
 */
function wpturbo_check_avif_support() {
    // Check transient first
    $cached_support = get_transient( 'wpturbo_avif_support' );

    if ( $cached_support !== false ) {
        return (bool) $cached_support;
    }

    // Check actual support
    $supported = false;

    if ( extension_loaded( 'imagick' ) ) {
        try {
            $imagick = new Imagick();
            $formats = $imagick->queryFormats( 'AVIF' );
            $supported = ! empty( $formats );
            $imagick->clear();
            $imagick->destroy();
        } catch ( Exception $e ) {
            wpturbo_log( 'AVIF support check failed: ' . $e->getMessage() );
            $supported = false;
        }
    }

    // Cache for one week
    set_transient( 'wpturbo_avif_support', $supported ? 1 : 0, WPTURBO_CACHE_DURATION );

    return $supported;
}

/**
 * Clear AVIF support cache
 */
function wpturbo_clear_avif_cache() {
    delete_transient( 'wpturbo_avif_support' );
}
// Hook to clear cache when plugins are activated/deactivated
add_action( 'activated_plugin', 'wpturbo_clear_avif_cache' );
add_action( 'deactivated_plugin', 'wpturbo_clear_avif_cache' );

/**
 * Helper function to determine primary format
 *
 * @param string $original_path Original file path
 * @param string $original_mime Original MIME type
 * @param int $original_size Original file size
 * @param array $created_formats Array of created formats
 * @param string $primary_format Primary format preference
 * @return array Array with path, mime, and size
 */
function wpturbo_determine_primary_format( $original_path, $original_mime, $original_size, $created_formats, $primary_format ) {
    $result = array(
        'path' => $original_path,
        'mime' => $original_mime,
        'size' => $original_size
    );

    if ( $primary_format === 'smallest' ) {
        // Find the smallest file (including original)
        $smallest_size = $original_size;
        $smallest_path = $original_path;
        $smallest_mime = $original_mime;

        foreach ( $created_formats as $format ) {
            if ( isset( $format['size'] ) && $format['size'] < $smallest_size ) {
                $smallest_size = $format['size'];
                $smallest_path = $format['path'];
                $smallest_mime = $format['mime'];
            }
        }

        $result = array(
            'path' => $smallest_path,
            'mime' => $smallest_mime,
            'size' => $smallest_size
        );

    } elseif ( $primary_format === 'avif' && isset( $created_formats['avif'] ) ) {
        $result = array(
            'path' => $created_formats['avif']['path'],
            'mime' => $created_formats['avif']['mime'],
            'size' => $created_formats['avif']['size']
        );

    } elseif ( $primary_format === 'webp' && isset( $created_formats['webp'] ) ) {
        $result = array(
            'path' => $created_formats['webp']['path'],
            'mime' => $created_formats['webp']['mime'],
            'size' => $created_formats['webp']['size']
        );
    }

    return $result;
}

/**
 * Check if image processing support is available
 *
 * @return bool True if GD or Imagick with required functions is available
 */
function wpturbo_has_image_support() {
    // Check for Imagick
    if ( extension_loaded( 'imagick' ) && class_exists( 'Imagick' ) ) {
        try {
            $imagick = new Imagick();
            $formats = $imagick->queryFormats();
            $imagick->clear();
            $imagick->destroy();
            return ! empty( $formats );
        } catch ( Exception $e ) {
            wpturbo_log( 'Imagick check failed: ' . $e->getMessage() );
        }
    }

    // Check for GD
    if ( extension_loaded( 'gd' ) && function_exists( 'imagecreatefromjpeg' ) ) {
        return true;
    }

    return false;
}

/**
 * Safely delete a file with logging
 *
 * @param string $file_path Path to file to delete
 * @return bool True on success, false on failure
 */
function wpturbo_safe_delete_file( $file_path ) {
    if ( ! file_exists( $file_path ) ) {
        return true;
    }

    if ( ! is_writable( $file_path ) ) {
        wpturbo_log( 'Cannot delete file (not writable): ' . $file_path );
        return false;
    }

    if ( unlink( $file_path ) ) {
        return true;
    }

    wpturbo_log( 'Failed to delete file: ' . $file_path );
    return false;
}

/**
 * Log messages to WordPress debug log
 *
 * @param string $message Message to log
 * @param string $level Log level (info, warning, error)
 */
function wpturbo_log( $message, $level = 'info' ) {
    if ( defined( 'WP_DEBUG' ) && WP_DEBUG && defined( 'WP_DEBUG_LOG' ) && WP_DEBUG_LOG ) {
        $log_message = '[WP Image Converter] [' . strtoupper( $level ) . '] ' . $message;
        error_log( $log_message );
    }
}

/**
 * Sanitize quality value
 *
 * @param mixed $value Quality value to sanitize
 * @return int Sanitized quality value between 1 and 100
 */
function wpturbo_sanitize_quality( $value ) {
    $value = absint( $value );
    return max( WPTURBO_MIN_QUALITY, min( WPTURBO_MAX_QUALITY, $value ) );
}

// Admin Settings Page with Tabs
add_action( 'admin_menu', 'wpturbo_add_settings_page' );
function wpturbo_add_settings_page() {
    add_options_page(
        'Image Converter Settings',
        'Image Converter',
        'manage_options',
        'wpturbo-converter-settings',
        'wpturbo_settings_page'
    );
}

function wpturbo_settings_page() {
    // Security check
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'wpturbo' ) );
    }

    // Get current tab
    $current_tab = isset( $_GET['tab'] ) ? sanitize_key( $_GET['tab'] ) : 'settings';

    // Get AVIF support status
    $avif_supported = wpturbo_check_avif_support();

    // Get total images for bulk convert tab
    $total_images = 0;
    if ( $current_tab === 'bulk' ) {
        $total_images = get_transient( 'wpturbo_bulk_total' );
        if ( $total_images === false ) {
            $total_args = array(
                'post_type' => 'attachment',
                'post_mime_type' => array( 'image/jpeg', 'image/png', 'image/gif' ),
                'post_status' => 'inherit',
                'posts_per_page' => -1,
                'fields' => 'ids'
            );
            $total_query = new WP_Query( $total_args );
            $total_images = $total_query->found_posts;
            set_transient( 'wpturbo_bulk_total', $total_images, HOUR_IN_SECONDS );
        }
    }

    ?>
    <div class="wrap">
        <h1>Image Converter Settings</h1>

        <h2 class="nav-tab-wrapper">
            <a href="<?php echo esc_url( admin_url( 'options-general.php?page=wpturbo-converter-settings&tab=settings' ) ); ?>"
               class="nav-tab <?php echo $current_tab === 'settings' ? 'nav-tab-active' : ''; ?>">
                Settings
            </a>
            <a href="<?php echo esc_url( admin_url( 'options-general.php?page=wpturbo-converter-settings&tab=bulk' ) ); ?>"
               class="nav-tab <?php echo $current_tab === 'bulk' ? 'nav-tab-active' : ''; ?>">
                Bulk Convert
            </a>
        </h2>

        <div class="wpturbo-tab-content">
            <?php
            if ( $current_tab === 'settings' ) {
                wpturbo_render_settings_tab();
            } elseif ( $current_tab === 'bulk' ) {
                wpturbo_render_bulk_tab( $avif_supported, $total_images );
            }
            ?>
        </div>
    </div>

    <style>
        .wpturbo-tab-content {
            margin-top: 20px;
        }
        .wpturbo-settings-container {
            background: #fff;
            border: 1px solid #ccd0d4;
            padding: 20px;
            margin: 20px 0;
        }
        .wpturbo-settings-container h2 {
            margin-top: 0;
        }
        .wpturbo-feature-highlight {
            background: #e7f5ff;
            border-left: 4px solid #2271b1;
            padding: 12px;
            margin: 15px 0;
        }
        .wpturbo-warning {
            background: #fff8e5;
            border-left: 4px solid #dba617;
            padding: 12px;
            margin: 15px 0;
        }
        .wpturbo-bulk-settings {
            background: #fff;
            border: 1px solid #ccd0d4;
            padding: 20px;
            margin: 20px 0;
        }
        .wpturbo-bulk-settings h2 {
            margin-top: 0;
        }
        #wpturbo-results > div {
            padding: 8px;
            border-bottom: 1px solid #f0f0f0;
        }
        #wpturbo-results > div:last-child {
            border-bottom: none;
        }
        #wpturbo-results .success {
            color: #046b04;
        }
        #wpturbo-results .skipped {
            color: #996800;
        }
        #wpturbo-results .failed {
            color: #d63638;
        }
    </style>
    <?php
}

/**
 * Render the settings tab
 */
function wpturbo_render_settings_tab() {
    ?>
    <p>Configure automatic image conversion for uploads.</p>

    <div class="wpturbo-settings-container">
        <h2>Conversion Settings</h2>
        <form method="post" action="options.php">
            <?php
            settings_fields( 'wpturbo_converter_settings' );
            do_settings_sections( 'wpturbo-converter-settings' );
            submit_button();
            ?>
        </form>
    </div>
    <?php
}

/**
 * Render the bulk convert tab
 *
 * @param bool $avif_supported Whether AVIF is supported
 * @param int $total_images Total number of images
 */
function wpturbo_render_bulk_tab( $avif_supported, $total_images ) {
    // Generate nonce for AJAX
    $nonce = wp_create_nonce( 'wpturbo_bulk_convert' );

    ?>
    <p>Convert existing images in your media library to WebP and/or AVIF format.</p>

    <?php if ( $total_images > 0 ) : ?>
        <p><strong>Found <?php echo esc_html( number_format( $total_images ) ); ?> images</strong> eligible for conversion.</p>
    <?php endif; ?>

    <div class="wpturbo-bulk-settings">
        <h2>Conversion Settings</h2>
        <table class="form-table">
            <tr>
                <th>Conversion Mode</th>
                <td>
                    <fieldset>
                        <label>
                            <input type="radio" name="wpturbo-bulk-mode" value="webp" checked />
                            <strong>WebP Only (Recommended)</strong>
                        </label>
                        <p class="description" style="margin-left: 25px;">Creates WebP for all image sizes - Best balance of compression and compatibility</p>

                        <br>

                        <label>
                            <input type="radio" name="wpturbo-bulk-mode" value="avif" <?php disabled( ! $avif_supported ); ?> />
                            <strong>AVIF Only</strong> <?php echo ! $avif_supported ? '(Not Supported)' : ''; ?>
                        </label>
                        <p class="description" style="margin-left: 25px;">Creates AVIF for all image sizes - Better compression but ~80% browser support</p>

                        <br>

                        <label>
                            <input type="radio" name="wpturbo-bulk-mode" value="both" <?php disabled( ! $avif_supported ); ?> />
                            <strong>Both WebP and AVIF</strong> <?php echo ! $avif_supported ? '(Requires AVIF Support)' : ''; ?>
                        </label>
                        <p class="description" style="margin-left: 25px;">Creates both formats (uses 2x storage) - Only if you need maximum compression</p>
                    </fieldset>
                </td>
            </tr>
            <tr id="wpturbo-primary-row">
                <th>Primary Format</th>
                <td>
                    <select id="wpturbo-bulk-primary">
                        <option value="smallest">Smallest File Size (Recommended)</option>
                        <option value="avif">Always AVIF</option>
                        <option value="webp">Always WebP</option>
                        <option value="original">Keep Original as Primary</option>
                    </select>
                    <p class="description">Which format to set as the primary in WordPress Media Library</p>
                </td>
            </tr>
            <tr>
                <th>Quality</th>
                <td>
                    <input type="number" id="wpturbo-bulk-quality" value="<?php echo esc_attr( WPTURBO_DEFAULT_QUALITY ); ?>"
                           min="<?php echo esc_attr( WPTURBO_MIN_QUALITY ); ?>"
                           max="<?php echo esc_attr( WPTURBO_MAX_QUALITY ); ?>" style="width: 80px;" />
                    <p class="description">Recommended: 80-90 for photos, 90-100 for graphics</p>
                </td>
            </tr>
            <tr>
                <th>Keep Original Full-Size</th>
                <td>
                    <label>
                        <input type="checkbox" id="wpturbo-bulk-keep-original" value="1" />
                        Keep original full-size JPEG/PNG/GIF files
                    </label>
                    <p class="description">In "Both" mode: keeps all 3 versions of full-size (Original + WebP + AVIF)</p>
                </td>
            </tr>
            <tr>
                <th>Delete Original Sub-Sizes</th>
                <td>
                    <label>
                        <input type="checkbox" id="wpturbo-bulk-delete-subsizes" value="1" checked />
                        Delete original thumbnail/medium/large sizes after conversion
                    </label>
                    <p class="description"><strong>Recommended:</strong> Saves storage by removing original thumbnails after creating converted versions</p>
                </td>
            </tr>
        </table>
    </div>

    <p>
        <button id="wpturbo-start-bulk" class="button button-primary button-large">Start Conversion</button>
        <button id="wpturbo-stop-bulk" class="button button-large" style="display:none;">Stop Conversion</button>
    </p>

    <div id="wpturbo-progress" style="margin-top: 20px;">
        <div id="wpturbo-progress-bar" style="display:none; background: #f0f0f0; border: 1px solid #ccc; border-radius: 3px; overflow: hidden; height: 30px; position: relative;">
            <div id="wpturbo-progress-fill" style="background: #2271b1; height: 100%; width: 0%; transition: width 0.3s;"></div>
            <span id="wpturbo-progress-text" style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); font-weight: bold; color: #333;"></span>
        </div>
        <div id="wpturbo-status" style="margin-top: 10px; font-size: 14px;"></div>
        <div id="wpturbo-results" style="margin-top: 20px; max-height: 400px; overflow-y: auto; background: #fff; border: 1px solid #ccd0d4; padding: 15px; display: none;"></div>
    </div>

    <script>
    jQuery(document).ready(function($) {
        let isConverting = false;
        let shouldStop = false;
        let totalConverted = 0;
        let totalSkipped = 0;
        let totalFailed = 0;
        let totalImages = <?php echo absint( $total_images ); ?>;

        $('#wpturbo-start-bulk').on('click', function() {
            if (isConverting) return;

            const mode = $('input[name="wpturbo-bulk-mode"]:checked').val();
            const quality = parseInt($('#wpturbo-bulk-quality').val());

            // Validate quality
            if (quality < <?php echo WPTURBO_MIN_QUALITY; ?> || quality > <?php echo WPTURBO_MAX_QUALITY; ?>) {
                alert('Quality must be between <?php echo WPTURBO_MIN_QUALITY; ?> and <?php echo WPTURBO_MAX_QUALITY; ?>');
                return;
            }

            let confirmMsg = 'This will convert ' + totalImages + ' images. Continue?';

            if (mode === 'both') {
                confirmMsg = 'This will create both WebP and AVIF versions of all ' + totalImages + ' images including all sizes (thumbnails, medium, large). Continue?';
            }

            if (!confirm(confirmMsg)) {
                return;
            }

            isConverting = true;
            shouldStop = false;
            totalConverted = 0;
            totalSkipped = 0;
            totalFailed = 0;

            $('#wpturbo-start-bulk').prop('disabled', true);
            $('#wpturbo-stop-bulk').show();
            $('#wpturbo-progress-bar').show();
            $('#wpturbo-results').html('').show();
            $('#wpturbo-status').html('<p><strong>Starting conversion...</strong></p>');

            const settings = {
                mode: mode,
                primary: $('#wpturbo-bulk-primary').val(),
                quality: quality,
                keep_original: $('#wpturbo-bulk-keep-original').is(':checked'),
                delete_subsizes: $('#wpturbo-bulk-delete-subsizes').is(':checked'),
                total: totalImages
            };

            convertImages(0, settings);
        });

        $('#wpturbo-stop-bulk').on('click', function() {
            shouldStop = true;
            $(this).prop('disabled', true).text('Stopping...');
        });

        function convertImages(offset, settings) {
            if (shouldStop) {
                isConverting = false;
                $('#wpturbo-start-bulk').prop('disabled', false);
                $('#wpturbo-stop-bulk').hide().prop('disabled', false).text('Stop Conversion');
                $('#wpturbo-status').html(
                    '<p style="color: #996800; font-weight: bold;">⚠ Conversion stopped by user.</p>' +
                    '<p>Total converted: ' + totalConverted + ' | Skipped: ' + totalSkipped + ' | Failed: ' + totalFailed + '</p>'
                );
                return;
            }

            $.ajax({
                url: ajaxurl,
                type: 'POST',
                timeout: 60000,
                data: {
                    action: 'wpturbo_bulk_convert',
                    offset: offset,
                    settings: settings,
                    nonce: <?php echo wp_json_encode( $nonce ); ?>
                },
                success: function(response) {
                    if (response.success) {
                        const data = response.data;

                        totalConverted += data.converted;
                        totalSkipped += data.skipped;
                        totalFailed += data.failed;

                        const progress = (data.processed / totalImages) * 100;
                        $('#wpturbo-progress-fill').css('width', progress + '%');
                        $('#wpturbo-progress-text').text(Math.round(progress) + '%');

                        $('#wpturbo-status').html(
                            '<p><strong>Processing:</strong> ' + data.processed + ' / ' + totalImages + ' images</p>' +
                            '<p><strong>Converted:</strong> <span style="color: #046b04;">' + totalConverted + '</span> | ' +
                            '<strong>Skipped:</strong> <span style="color: #996800;">' + totalSkipped + '</span> | ' +
                            '<strong>Failed:</strong> <span style="color: #d63638;">' + totalFailed + '</span></p>'
                        );

                        if (data.current_image) {
                            let statusClass = 'success';
                            if (data.current_image.message.includes('Skipped')) {
                                statusClass = 'skipped';
                            } else if (data.current_image.message.includes('Failed')) {
                                statusClass = 'failed';
                            }

                            $('#wpturbo-results').prepend(
                                '<div class="' + statusClass + '">' +
                                '<strong>' + $('<div>').text(data.current_image.title).html() + '</strong>: ' +
                                $('<div>').text(data.current_image.message).html() +
                                '</div>'
                            );
                        }

                        if (data.has_more) {
                            convertImages(data.next_offset, settings);
                        } else {
                            isConverting = false;
                            $('#wpturbo-start-bulk').prop('disabled', false);
                            $('#wpturbo-stop-bulk').hide().prop('disabled', false).text('Stop Conversion');
                            $('#wpturbo-progress-fill').css('background', '#00a32a');
                            $('#wpturbo-status').html(
                                '<p style="color: #00a32a; font-weight: bold; font-size: 16px;">✓ Conversion Complete!</p>' +
                                '<p><strong>Total Converted:</strong> <span style="color: #046b04;">' + totalConverted + '</span> | ' +
                                '<strong>Skipped:</strong> <span style="color: #996800;">' + totalSkipped + '</span> | ' +
                                '<strong>Failed:</strong> <span style="color: #d63638;">' + totalFailed + '</span></p>'
                            );
                        }
                    } else {
                        isConverting = false;
                        $('#wpturbo-start-bulk').prop('disabled', false);
                        $('#wpturbo-stop-bulk').hide();
                        const errorMsg = response.data && response.data.message ? response.data.message : 'Unknown error';
                        $('#wpturbo-status').html('<p style="color: #d63638; font-weight: bold;">✗ Error: ' + $('<div>').text(errorMsg).html() + '</p>');
                    }
                },
                error: function(xhr, status, error) {
                    isConverting = false;
                    $('#wpturbo-start-bulk').prop('disabled', false);
                    $('#wpturbo-stop-bulk').hide();
                    $('#wpturbo-status').html('<p style="color: #d63638; font-weight: bold;">✗ AJAX error: ' + $('<div>').text(error).html() + '</p>');
                }
            });
        }
    });
    </script>
    <?php
}

add_action( 'admin_init', 'wpturbo_register_settings' );
function wpturbo_register_settings() {
    register_setting( 'wpturbo_converter_settings', 'wpturbo_conversion_mode' );
    register_setting( 'wpturbo_converter_settings', 'wpturbo_browser_detection' );
    register_setting( 'wpturbo_converter_settings', 'wpturbo_primary_format' );
    register_setting( 'wpturbo_converter_settings', 'wpturbo_quality', array(
        'type' => 'integer',
        'default' => 85,
        'sanitize_callback' => 'wpturbo_sanitize_quality'
    ) );
    register_setting( 'wpturbo_converter_settings', 'wpturbo_keep_original' );
    register_setting( 'wpturbo_converter_settings', 'wpturbo_delete_original_subsizes' );
    register_setting( 'wpturbo_converter_settings', 'wpturbo_auto_delete_on_remove' );

    add_settings_section(
        'wpturbo_main_section',
        '',
        'wpturbo_main_section_callback',
        'wpturbo-converter-settings'
    );

    add_settings_field(
        'wpturbo_conversion_mode',
        'Conversion Mode',
        'wpturbo_conversion_mode_field',
        'wpturbo-converter-settings',
        'wpturbo_main_section'
    );

    add_settings_field(
        'wpturbo_browser_detection',
        'Browser Detection',
        'wpturbo_browser_detection_field',
        'wpturbo-converter-settings',
        'wpturbo_main_section'
    );

    add_settings_field(
        'wpturbo_primary_format',
        'Primary Format',
        'wpturbo_primary_format_field',
        'wpturbo-converter-settings',
        'wpturbo_main_section'
    );

    add_settings_field(
        'wpturbo_quality',
        'Image Quality (1-100)',
        'wpturbo_quality_field',
        'wpturbo-converter-settings',
        'wpturbo_main_section'
    );

    add_settings_field(
        'wpturbo_keep_original',
        'Keep Original Full-Size',
        'wpturbo_keep_original_field',
        'wpturbo-converter-settings',
        'wpturbo_main_section'
    );

    add_settings_field(
        'wpturbo_delete_original_subsizes',
        'Delete Original Sub-Sizes',
        'wpturbo_delete_original_subsizes_field',
        'wpturbo-converter-settings',
        'wpturbo_main_section'
    );

    add_settings_field(
        'wpturbo_auto_delete_on_remove',
        'Auto-Delete on Media Remove',
        'wpturbo_auto_delete_on_remove_field',
        'wpturbo-converter-settings',
        'wpturbo_main_section'
    );
}

function wpturbo_main_section_callback() {
    // Empty
}

function wpturbo_conversion_mode_field() {
    $value = get_option( 'wpturbo_conversion_mode', 'webp' );
    $avif_supported = wpturbo_check_avif_support();

    ?>
    <fieldset>
        <label>
            <input type="radio" name="wpturbo_conversion_mode" value="webp" <?php checked( $value, 'webp' ); ?> />
            <strong>WebP Only (Recommended)</strong>
        </label>
        <p class="description" style="margin-left: 25px;">Creates only WebP versions. Excellent compression (25-35% smaller), 96%+ browser support, widely compatible.</p>

        <br>

        <label>
            <input type="radio" name="wpturbo_conversion_mode" value="avif" <?php checked( $value, 'avif' ); ?> <?php disabled( ! $avif_supported ); ?> />
            <strong>AVIF Only</strong> <?php echo ! $avif_supported ? '(Not Supported)' : ''; ?>
        </label>
        <p class="description" style="margin-left: 25px;">Creates only AVIF versions. Better compression than WebP, but less browser support (~80%).</p>

        <br>

        <label>
            <input type="radio" name="wpturbo_conversion_mode" value="both" <?php checked( $value, 'both' ); ?> <?php disabled( ! $avif_supported ); ?> />
            <strong>Both WebP and AVIF</strong> <?php echo ! $avif_supported ? '(Requires AVIF Support)' : ''; ?>
        </label>
        <p class="description" style="margin-left: 25px;">Creates both formats (uses 2x storage). Only recommended if you need maximum compression and have ample storage.</p>
    </fieldset>

    <?php if ( ! $avif_supported ) : ?>
        <div class="wpturbo-warning">
            <strong>⚠ AVIF Not Supported:</strong> Your server's ImageMagick doesn't support AVIF. Only WebP conversion is available.
        </div>
    <?php else : ?>
        <?php if ( $value === 'webp' ) : ?>
            <div class="wpturbo-feature-highlight">
                <strong>✅ Recommended Setting:</strong> WebP provides the best balance of compression, compatibility, and storage efficiency for most websites.
            </div>
        <?php endif; ?>
    <?php endif; ?>
    <?php
}

function wpturbo_browser_detection_field() {
    $value = get_option( 'wpturbo_browser_detection', true );
    $conversion_mode = get_option( 'wpturbo_conversion_mode', 'webp' );

    ?>
    <label>
        <input type="checkbox" name="wpturbo_browser_detection" value="1" <?php checked( 1, $value ); ?> <?php disabled( $conversion_mode !== 'both' ); ?> />
        Automatically serve the best format based on browser support
    </label>

    <?php if ( $conversion_mode === 'both' ) : ?>
        <p class="description">
            Detects browser capabilities and serves the optimal format for ALL image sizes:
            <br>• AVIF (best compression) → WebP (fallback) → Original (legacy browsers)
        </p>
    <?php else : ?>
        <p class="description" style="color: #d63638;">
            <strong>Browser detection requires "Both WebP and AVIF" conversion mode.</strong>
        </p>
    <?php endif; ?>
    <?php
}

function wpturbo_primary_format_field() {
    $value = get_option( 'wpturbo_primary_format', 'smallest' );
    $conversion_mode = get_option( 'wpturbo_conversion_mode', 'webp' );

    ?>
    <select name="wpturbo_primary_format">
        <option value="smallest" <?php selected( $value, 'smallest' ); ?>>Smallest File Size (Recommended)</option>
        <option value="avif" <?php selected( $value, 'avif' ); ?> <?php disabled( $conversion_mode === 'webp' ); ?>>Always AVIF <?php echo $conversion_mode === 'webp' ? '(N/A in WebP-only mode)' : ''; ?></option>
        <option value="webp" <?php selected( $value, 'webp' ); ?> <?php disabled( $conversion_mode === 'avif' ); ?>>Always WebP <?php echo $conversion_mode === 'avif' ? '(N/A in AVIF-only mode)' : ''; ?></option>
        <option value="original" <?php selected( $value, 'original' ); ?>>Keep Original as Primary</option>
    </select>
    <p class="description">
        Which format WordPress uses as the primary attachment. This determines what shows in the Media Library.
        <?php if ( $conversion_mode === 'both' && get_option( 'wpturbo_browser_detection', true ) ) : ?>
            <br><strong>Note:</strong> Browsers will still receive the best format based on their support.
        <?php endif; ?>
    </p>
    <?php
}

function wpturbo_quality_field() {
    $value = get_option( 'wpturbo_quality', 85 );
    echo '<input type="number" name="wpturbo_quality" value="' . esc_attr( $value ) . '" min="1" max="100" style="width: 80px;" />';
    echo '<p class="description">Recommended: 80-90 for photos, 90-100 for graphics/logos. Applies to all image sizes.</p>';
}

function wpturbo_keep_original_field() {
    $value = get_option( 'wpturbo_keep_original', false );
    $conversion_mode = get_option( 'wpturbo_conversion_mode', 'webp' );

    echo '<label><input type="checkbox" name="wpturbo_keep_original" value="1" ' . checked( 1, $value, false ) . ' /> ';
    echo 'Keep original full-size JPEG/PNG/GIF file</label>';

    if ( $conversion_mode === 'both' ) {
        echo '<p class="description">Controls only the FULL-SIZE original. When enabled, keeps Original + WebP + AVIF for the full-size image.</p>';
    } elseif ( $conversion_mode === 'webp' ) {
        echo '<p class="description">When enabled, keeps both Original and WebP for full-size. When disabled, only keeps WebP.</p>';
    } elseif ( $conversion_mode === 'avif' ) {
        echo '<p class="description">When enabled, keeps both Original and AVIF for full-size. When disabled, only keeps AVIF.</p>';
    }
}

function wpturbo_delete_original_subsizes_field() {
    $value = get_option( 'wpturbo_delete_original_subsizes', true );

    echo '<label><input type="checkbox" name="wpturbo_delete_original_subsizes" value="1" ' . checked( 1, $value, false ) . ' /> ';
    echo 'Delete original thumbnail/medium/large sizes after conversion</label>';
    echo '<p class="description"><strong>Recommended:</strong> Saves storage by removing original format thumbnails after creating WebP/AVIF versions. The converted thumbnails will be served instead.</p>';
}

function wpturbo_auto_delete_on_remove_field() {
    $value = get_option( 'wpturbo_auto_delete_on_remove', true );

    echo '<label><input type="checkbox" name="wpturbo_auto_delete_on_remove" value="1" ' . checked( 1, $value, false ) . ' /> ';
    echo 'Automatically delete all image sizes when removing from Media Library</label>';
    echo '<p class="description">When enabled, deleting an image from Media Library will remove the main file plus all sub-sizes (thumbnails, medium, large) in all formats (original, WebP, AVIF). When disabled, only WordPress default deletion occurs.</p>';
}





// AJAX handler for bulk conversion
add_action( 'wp_ajax_wpturbo_bulk_convert', 'wpturbo_ajax_bulk_convert' );
function wpturbo_ajax_bulk_convert() {
    check_ajax_referer( 'wpturbo_bulk_convert', 'nonce' );

    if ( ! current_user_can( 'manage_options' ) ) {
        wp_send_json_error( array( 'message' => 'Unauthorized' ) );
    }

    $offset = isset( $_POST['offset'] ) ? absint( $_POST['offset'] ) : 0;
    $settings = isset( $_POST['settings'] ) ? wp_unslash( $_POST['settings'] ) : array();
    $batch_size = WPTURBO_BATCH_SIZE;

    // Sanitize settings
    $mode = isset( $settings['mode'] ) ? sanitize_text_field( $settings['mode'] ) : 'both';
    $primary = isset( $settings['primary'] ) ? sanitize_text_field( $settings['primary'] ) : 'smallest';
    $quality = isset( $settings['quality'] ) ? wpturbo_sanitize_quality( $settings['quality'] ) : WPTURBO_DEFAULT_QUALITY;
    $keep_original = isset( $settings['keep_original'] ) && $settings['keep_original'];
    $delete_subsizes = isset( $settings['delete_subsizes'] ) && $settings['delete_subsizes'];
    $total = isset( $settings['total'] ) ? absint( $settings['total'] ) : 0;

    $args = array(
        'post_type' => 'attachment',
        'post_mime_type' => array( 'image/jpeg', 'image/png', 'image/gif' ),
        'post_status' => 'inherit',
        'posts_per_page' => $batch_size,
        'offset' => $offset,
        'orderby' => 'ID',
        'order' => 'ASC'
    );

    $query = new WP_Query( $args );

    $converted = 0;
    $skipped = 0;
    $failed = 0;
    $current_image = null;

    if ( $query->have_posts() ) {
        while ( $query->have_posts() ) {
            $query->the_post();
            $attachment_id = get_the_ID();
            $file_path = get_attached_file( $attachment_id );

            if ( ! file_exists( $file_path ) ) {
                $current_image = array(
                    'title' => get_the_title(),
                    'message' => 'Skipped (file not found)'
                );
                $skipped++;
                continue;
            }

            // Check file size
            $file_size = filesize( $file_path );
            if ( $file_size > WPTURBO_MAX_IMAGE_SIZE ) {
                $current_image = array(
                    'title' => get_the_title(),
                    'message' => 'Skipped (file too large: ' . size_format( $file_size ) . ')'
                );
                $skipped++;
                continue;
            }

            $original_size = $file_size;
            $created_formats = array();

            // Create formats based on mode for full-size image
            if ( $mode === 'webp' || $mode === 'both' ) {
                $webp = wpturbo_convert_image( $file_path, 'webp', $quality );
                if ( $webp && isset( $webp['path'] ) && file_exists( $webp['path'] ) ) {
                    $created_formats['webp'] = array(
                        'path' => $webp['path'],
                        'size' => filesize( $webp['path'] ),
                        'mime' => $webp['mime']
                    );
                }
            }

            if ( $mode === 'avif' || $mode === 'both' ) {
                $avif = wpturbo_convert_image( $file_path, 'avif', $quality );
                if ( $avif && isset( $avif['path'] ) && file_exists( $avif['path'] ) ) {
                    $created_formats['avif'] = array(
                        'path' => $avif['path'],
                        'size' => filesize( $avif['path'] ),
                        'mime' => $avif['mime']
                    );
                }
            }

            if ( empty( $created_formats ) ) {
                $current_image = array(
                    'title' => get_the_title(),
                    'message' => 'Failed to convert'
                );
                $failed++;
                continue;
            }

            // Determine primary format using helper function
            $primary_data = wpturbo_determine_primary_format( $file_path, get_post_mime_type( $attachment_id ), $original_size, $created_formats, $primary );
            $primary_path = $primary_data['path'];
            $primary_mime = $primary_data['mime'];

            // Update attachment
            update_attached_file( $attachment_id, $primary_path );
            wp_update_post( array(
                'ID' => $attachment_id,
                'post_mime_type' => $primary_mime
            ) );

            // Delete original if needed
            if ( ! $keep_original && $primary_path !== $file_path ) {
                if ( ! wpturbo_safe_delete_file( $file_path ) ) {
                    wpturbo_log( 'Failed to delete original file during bulk conversion: ' . $file_path );
                }
            }

            // Regenerate metadata (this triggers sub-size conversion via our hook)
            require_once( ABSPATH . 'wp-admin/includes/image.php' );
            $metadata = wp_generate_attachment_metadata( $attachment_id, $primary_path );

            // Delete original sub-sizes if requested
            if ( $delete_subsizes && isset( $metadata['sizes'] ) ) {
                $base_dir = dirname( $file_path );

                foreach ( $metadata['sizes'] as $size_data ) {
                    if ( isset( $size_data['file'] ) ) {
                        $size_file = $base_dir . '/' . $size_data['file'];
                        $size_ext = pathinfo( $size_file, PATHINFO_EXTENSION );

                        // Only delete if it's the original format (not webp/avif)
                        if ( in_array( strtolower( $size_ext ), array( 'jpg', 'jpeg', 'png', 'gif' ), true ) && file_exists( $size_file ) ) {
                            // Verify converted version exists before deleting
                            $size_basename = pathinfo( $size_file, PATHINFO_FILENAME );
                            $size_dir = dirname( $size_file );
                            $has_converted = false;

                            if ( $mode === 'webp' || $mode === 'both' ) {
                                $has_converted = $has_converted || file_exists( $size_dir . '/' . $size_basename . '.webp' );
                            }
                            if ( $mode === 'avif' || $mode === 'both' ) {
                                $has_converted = $has_converted || file_exists( $size_dir . '/' . $size_basename . '.avif' );
                            }

                            if ( $has_converted ) {
                                wpturbo_safe_delete_file( $size_file );
                            }
                        }
                    }
                }
            }

            // Store alternative formats
            $alternatives = array();
            foreach ( $created_formats as $format_name => $format_data ) {
                $alternatives[ $format_name ] = array(
                    'path' => $format_data['path'],
                    'size' => $format_data['size']
                );
            }
            if ( $keep_original && $primary_path !== $file_path ) {
                $alternatives['original'] = array(
                    'path' => $file_path,
                    'size' => $original_size
                );
            }
            $metadata['wpturbo_alternatives'] = $alternatives;

            wp_update_attachment_metadata( $attachment_id, $metadata );

            // Build message
            $formats_created = array();
            if ( isset( $created_formats['webp'] ) ) {
                $formats_created[] = 'WebP';
            }
            if ( isset( $created_formats['avif'] ) ) {
                $formats_created[] = 'AVIF';
            }

            $primary_format = pathinfo( $primary_path, PATHINFO_EXTENSION );
            $saved_kb = round( ( $original_size - filesize( $primary_path ) ) / 1024, 2 );

            // Count sub-sizes converted
            $subsizes_count = isset( $metadata['sizes'] ) ? count( $metadata['sizes'] ) : 0;

            $message = 'Created ' . implode( ' + ', $formats_created );
            $message .= ' | Primary: ' . strtoupper( $primary_format );
            $message .= ' | ' . $subsizes_count . ' sub-sizes';
            $message .= ' | Saved: ' . $saved_kb . ' KB';

            $current_image = array(
                'title' => get_the_title(),
                'message' => $message
            );
            $converted++;
        }
        wp_reset_postdata();
    }

    $response = array(
        'total' => $total,
        'processed' => min( $offset + $batch_size, $total ),
        'converted' => $converted,
        'skipped' => $skipped,
        'failed' => $failed,
        'has_more' => $query->post_count === $batch_size,
        'next_offset' => $offset + $batch_size,
        'current_image' => $current_image
    );

    wp_send_json_success( $response );
}

/**
 * Clean up plugin data on uninstall
 * Note: This should be called from an uninstall.php file or uninstall hook
 */
function wpturbo_uninstall_cleanup() {
    // Remove all plugin options
    delete_option( 'wpturbo_conversion_mode' );
    delete_option( 'wpturbo_browser_detection' );
    delete_option( 'wpturbo_primary_format' );
    delete_option( 'wpturbo_quality' );
    delete_option( 'wpturbo_keep_original' );
    delete_option( 'wpturbo_delete_original_subsizes' );
    delete_option( 'wpturbo_auto_delete_on_remove' );

    // Remove transients
    delete_transient( 'wpturbo_avif_support' );
    delete_transient( 'wpturbo_bulk_total' );

    // Note: We intentionally DO NOT delete converted image files
    // as they may be actively used by the website
}

/**
 * Delete all image sizes including WebP and AVIF versions when attachment is deleted
 */
add_action( 'delete_attachment', 'wpturbo_delete_attachment_files', 10, 2 );
function wpturbo_delete_attachment_files( $attachment_id, $post ) {
    // Check if auto-delete is enabled
    if ( ! get_option( 'wpturbo_auto_delete_on_remove', true ) ) {
        return;
    }

    // Only process image attachments
    if ( ! wp_attachment_is_image( $attachment_id ) ) {
        return;
    }

    $file_path = get_attached_file( $attachment_id );

    if ( ! $file_path || ! file_exists( $file_path ) ) {
        return;
    }

    $metadata = wp_get_attachment_metadata( $attachment_id );
    $upload_dir = wp_upload_dir();
    $base_dir = dirname( $file_path );
    $file_info = pathinfo( $file_path );

    // Array to store all files to delete
    $files_to_delete = array();

    // Add the main file
    $files_to_delete[] = $file_path;

    // Add WebP and AVIF versions of the main file
    $webp_main = $base_dir . '/' . $file_info['filename'] . '.webp';
    $avif_main = $base_dir . '/' . $file_info['filename'] . '.avif';

    if ( file_exists( $webp_main ) ) {
        $files_to_delete[] = $webp_main;
    }
    if ( file_exists( $avif_main ) ) {
        $files_to_delete[] = $avif_main;
    }

    // Check for original format files if current is webp/avif
    if ( in_array( strtolower( $file_info['extension'] ), array( 'webp', 'avif' ), true ) ) {
        $original_extensions = array( 'jpg', 'jpeg', 'png', 'gif' );
        foreach ( $original_extensions as $ext ) {
            $original_file = $base_dir . '/' . $file_info['filename'] . '.' . $ext;
            if ( file_exists( $original_file ) ) {
                $files_to_delete[] = $original_file;
            }
        }
    }

    // Process all sub-sizes (thumbnails, medium, large, etc.)
    if ( isset( $metadata['sizes'] ) && is_array( $metadata['sizes'] ) ) {
        foreach ( $metadata['sizes'] as $size_name => $size_data ) {
            if ( ! isset( $size_data['file'] ) ) {
                continue;
            }

            $size_file = $base_dir . '/' . $size_data['file'];
            $size_info = pathinfo( $size_file );

            // Add the sub-size file
            if ( file_exists( $size_file ) ) {
                $files_to_delete[] = $size_file;
            }

            // Add WebP and AVIF versions of this sub-size
            $webp_size = $base_dir . '/' . $size_info['filename'] . '.webp';
            $avif_size = $base_dir . '/' . $size_info['filename'] . '.avif';

            if ( file_exists( $webp_size ) ) {
                $files_to_delete[] = $webp_size;
            }
            if ( file_exists( $avif_size ) ) {
                $files_to_delete[] = $avif_size;
            }

            // Check for original format files if current sub-size is webp/avif
            if ( in_array( strtolower( $size_info['extension'] ), array( 'webp', 'avif' ), true ) ) {
                $original_extensions = array( 'jpg', 'jpeg', 'png', 'gif' );
                foreach ( $original_extensions as $ext ) {
                    $original_size_file = $base_dir . '/' . $size_info['filename'] . '.' . $ext;
                    if ( file_exists( $original_size_file ) ) {
                        $files_to_delete[] = $original_size_file;
                    }
                }
            }
        }
    }

    // Remove duplicates
    $files_to_delete = array_unique( $files_to_delete );

    // Delete all files
    $deleted_count = 0;
    $failed_count = 0;

    foreach ( $files_to_delete as $file ) {
        if ( wpturbo_safe_delete_file( $file ) ) {
            $deleted_count++;
        } else {
            $failed_count++;
        }
    }

    // Log summary
    if ( $deleted_count > 0 ) {
        wpturbo_log( sprintf(
            'Deleted %d files for attachment ID %d (filename: %s). Failed: %d',
            $deleted_count,
            $attachment_id,
            basename( $file_path ),
            $failed_count
        ), 'info' );
    }

    if ( $failed_count > 0 ) {
        wpturbo_log( sprintf(
            'Failed to delete %d files for attachment ID %d',
            $failed_count,
            $attachment_id
        ), 'warning' );
    }
}
