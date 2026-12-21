<?php
/**
 * Title: Add Featured Images to RSS Feed
 * Author: Christos Kanotidis
 * Version: 1.1
 * Usage: Add featured images to RSS feed
 */

if (!function_exists('mailrelay_v9_safe_encode')) {

    // --- CONFIGURATION HELPER ---
    function mailrelay_v9_get_settings()
    {
        return [
            'inject_excerpt' => true,   // <description>
            'inject_content' => true,   // <content:encoded>
            'image_size'     => 'medium', // 'medium', 'full' or 'large'
        ];
    }
    // ----------------------------

    /**
     * Helper: Clean URL Encoding
     */
    function mailrelay_v9_safe_encode($url)
    {
        if (empty($url)) return '';
        $parts = parse_url($url);
        if (!$parts || !isset($parts['host'])) return $url;

        $encoded_url = $parts['scheme'] . '://' . $parts['host'];
        if (isset($parts['path'])) {
            $path_parts = explode('/', $parts['path']);
            foreach ($path_parts as &$part) {
                $part = rawurlencode(urldecode($part));
            }
            $encoded_url .= implode('/', $path_parts);
        }
        return $encoded_url;
    }

    /**
     * Helper: Get Image URL
     */
    function mailrelay_v9_get_image_url($post_id)
    {
        $thumbnail_id = get_post_thumbnail_id($post_id);
        if (!$thumbnail_id) return '';

        $settings = mailrelay_v9_get_settings();
        $img_data = wp_get_attachment_image_src($thumbnail_id, $settings['image_size']);
        // Fallback to full if medium doesn't exist
        if (!$img_data) $img_data = wp_get_attachment_image_src($thumbnail_id, 'full');

        if (!$img_data) return '';

        $url = $img_data[0];

        // Prefer original over WebP if possible (Mailrelay support check)
        if (strpos($url, '.webp') !== false) {
            $original_url = wp_get_original_image_url($thumbnail_id);
            if ($original_url && strpos($original_url, '.webp') === false) {
                $url = $original_url;
            }
        }

        return mailrelay_v9_safe_encode($url);
    }

    /**
     * Helper: Generate HTML Tag
     */
    function mailrelay_v9_generate_html($post_id)
    {
        $img_src = mailrelay_v9_get_image_url($post_id);
        if (!$img_src) return '';

        $thumbnail_id = get_post_thumbnail_id($post_id);
        $alt_text = get_post_meta($thumbnail_id, '_wp_attachment_image_alt', true) ?: get_the_title($post_id);

        // VINTAGE MARKUP: Compatible with most email clients
        // Added block display style to try and force new line
        return sprintf(
            '<div style="max-width:600px; margin-bottom:15px;"><img src="%s" alt="%s" width="600" border="0" style="display:block; max-width:100%%; height:auto;" /></div>',
            esc_url($img_src),
            esc_attr($alt_text)
        );
    }

    /**
     * Content Injection
     */
    function mailrelay_v9_inject_content($content)
    {
        $post_id = get_the_ID();
        if (!$post_id || !has_post_thumbnail($post_id)) return $content;

        // Simple check to avoid double injection if multiple filters run
        if (strpos($content, 'mailrelay_v9_structure') !== false) return $content;

        $image_html = mailrelay_v9_generate_html($post_id);

        return $image_html . $content;
    }

    /**
     * XML Media Tags
     */
    function mailrelay_v9_add_tags()
    {
        $post_id = get_the_ID();
        if (!$post_id || !has_post_thumbnail($post_id)) return;

        $safe_url = mailrelay_v9_get_image_url($post_id);
        if (!$safe_url) return;

        $thumbnail_id = get_post_thumbnail_id($post_id);
        $mime_type = get_post_mime_type($thumbnail_id);

        // Ensure valid mime type
        if (!$mime_type || strpos($mime_type, 'image/') === false) {
            if (strpos($safe_url, '.png') !== false) $mime_type = 'image/png';
            elseif (strpos($safe_url, '.gif') !== false) $mime_type = 'image/gif';
            else $mime_type = 'image/jpeg';
        }

        // Output Media RSS tags
        printf('<media:content url="%s" type="%s" medium="image" />', esc_url($safe_url), esc_attr($mime_type));
        printf('<media:thumbnail url="%s" />', esc_url($safe_url));
        echo '<enclosure url="' . esc_url($safe_url) . '" length="512000" type="' . esc_attr($mime_type) . '" />';
    }

    function mailrelay_v9_ns()
    {
        echo 'xmlns:media="http://search.yahoo.com/mrss/" ';
    }

    function mailrelay_v9_headers()
    {
        if (is_feed()) nocache_headers();
    }

    // --- HOOKS ---
    add_action('send_headers', 'mailrelay_v9_headers');

    $settings = mailrelay_v9_get_settings();

    // Content/Excerpt Injection
    if ($settings['inject_excerpt']) {
        add_filter('the_excerpt_rss', 'mailrelay_v9_inject_content', 9999);
    }
    if ($settings['inject_content']) {
        add_filter('the_content_feed', 'mailrelay_v9_inject_content', 9999);
    }

    // Media Tags
    add_action('rss2_item', 'mailrelay_v9_add_tags');
    add_action('rss2_ns', 'mailrelay_v9_ns');
}
