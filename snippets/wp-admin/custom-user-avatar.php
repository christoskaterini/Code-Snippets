<?php
/**
 * Title: Custom User Avatar
 * Author: Christos Kanotidis
 * Version: 1.0
 * Usage: Add a custom avatar to user profile
 */

// Enqueue media scripts for image selection
add_action('admin_enqueue_scripts', 'custom_avatar_media_scripts');
function custom_avatar_media_scripts($hook) {
    // Only load on user profile and edit user pages
    if ($hook !== 'profile.php' && $hook !== 'user-edit.php') return;

    // Enqueue WordPress media scripts
    wp_enqueue_media();
    wp_enqueue_script('custom-avatar-media-uploader', '', array('jquery', 'media-upload'), null, true);
}

// Add custom avatar field to user profile
add_action('show_user_profile', 'custom_avatar_media_field');
add_action('edit_user_profile', 'custom_avatar_media_field');
function custom_avatar_media_field($user) {
    // Check user permissions
    if (!current_user_can('upload_files', $user->ID)) return;

    // Get current custom avatar
    $custom_avatar_id = get_user_meta($user->ID, 'custom_avatar_media_id', true);
    $custom_avatar_url = $custom_avatar_id ? wp_get_attachment_url($custom_avatar_id) : '';
    ?>
    <h3>Custom Profile Picture</h3>
    <table class="form-table">
        <tr>
            <th><label for="custom_avatar_media">Custom Avatar</label></th>
            <td>
                <div id="custom-avatar-preview">
                    <?php if ($custom_avatar_url) : ?>
                        <img src="<?php echo esc_url($custom_avatar_url); ?>" style="max-width:150px; max-height:150px;" />
                    <?php endif; ?>
                </div>
                <input type="hidden" name="custom_avatar_media_id" id="custom_avatar_media_id" value="<?php echo esc_attr($custom_avatar_id); ?>" />
                <button type="button" class="button" id="upload-custom-avatar">Select from Media Library</button>

                <?php if ($custom_avatar_url) : ?>
                    <button type="button" class="button" id="remove-custom-avatar">Remove Avatar</button>
                <?php endif; ?>

                <script>
                jQuery(document).ready(function($) {
                    // Media library uploader
                    $('#upload-custom-avatar').on('click', function(e) {
                        e.preventDefault();

                        // Create media uploader
                        var mediaUploader = wp.media({
                            title: 'Select Profile Picture',
                            button: {
                                text: 'Use this image'
                            },
                            multiple: false
                        });

                        // When image is selected
                        mediaUploader.on('select', function() {
                            var attachment = mediaUploader.state().get('selection').first().toJSON();

                            // Update hidden input and preview
                            $('#custom_avatar_media_id').val(attachment.id);
                            $('#custom-avatar-preview').html(
                                '<img src="' + attachment.url + '" style="max-width:150px; max-height:150px;" />'
                            );
                        });

                        // Open media uploader
                        mediaUploader.open();
                    });

                    // Remove avatar functionality
                    $('#remove-custom-avatar').on('click', function(e) {
                        e.preventDefault();
                        $('#custom_avatar_media_id').val('');
                        $('#custom-avatar-preview').html('');
                    });
                });
                </script>
            </td>
        </tr>
    </table>
    <?php
}

// Save custom avatar when profile is updated
add_action('personal_options_update', 'save_custom_avatar_media');
add_action('edit_user_profile_update', 'save_custom_avatar_media');
function save_custom_avatar_media($user_id) {
    // Check user permissions
    if (!current_user_can('upload_files', $user_id)) return;

    // Save or remove avatar
    if (isset($_POST['custom_avatar_media_id']) && !empty($_POST['custom_avatar_media_id'])) {
        $avatar_id = intval($_POST['custom_avatar_media_id']);
        update_user_meta($user_id, 'custom_avatar_media_id', $avatar_id);
    } else {
        delete_user_meta($user_id, 'custom_avatar_media_id');
    }
}

// Replace default avatar with custom avatar
add_filter('get_avatar_url', 'custom_media_avatar_url', 10, 3);
function custom_media_avatar_url($url, $id_or_email, $args) {
    // Determine user ID
    $user_id = is_numeric($id_or_email) ? $id_or_email :
               (is_object($id_or_email) ? $id_or_email->user_id :
               get_user_by('email', $id_or_email)->ID);

    // Get custom avatar media ID
    $custom_avatar_id = get_user_meta($user_id, 'custom_avatar_media_id', true);

    // Return custom avatar URL if exists
    return $custom_avatar_id ? wp_get_attachment_url($custom_avatar_id) : $url;
}

// Optional: Restrict avatar to specific image types
add_filter('wp_get_attachment_image_src', 'restrict_avatar_image_types', 10, 4);
function restrict_avatar_image_types($image, $attachment_id, $size, $icon) {
    // Get attachment mime type
    $mime_type = get_post_mime_type($attachment_id);

    // Allowed image types
    $allowed_types = array('image/jpeg', 'image/png', 'image/gif', 'image/webp');

    // Return null if not an allowed image type
    return in_array($mime_type, $allowed_types) ? $image : null;
}
