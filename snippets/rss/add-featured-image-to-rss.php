<?php
/**
 * Title: Add Featured Image to RSS
 * Author: Christos Kanotidis
 * Version: 1.0
 * Usage: Adds the featured image to the RSS feed.
 */

function add_featured_image_to_rss($content) {
    global $post;
    if (has_post_thumbnail($post->ID)) {
        $content = '<div>' . get_the_post_thumbnail($post->ID, 'medium', array('style' => 'margin-bottom:15px;')) . '</div>' . $content;
    }
    return $content;
}
add_filter('the_excerpt_rss', 'add_featured_image_to_rss');
add_filter('the_content_feed', 'add_featured_image_to_rss');
