<?php
/**
 * Title: Add Custom Post Type to RSS Feed
 * Author: Christos Kanotidis
 * Version: 1.0
 * Usage: Adds custom post types to the RSS feed.
 */
function include_pods_in_rss($query) {
    if ($query->is_feed && !isset($query->query_vars['post_type'])) {
        // Replace 'MY-CPT-NAME' with the correct slug of your Pod
        $query->set('post_type', array('post', 'MY-CPT-NAME'));
    }
    return $query;
}
add_filter('pre_get_posts', 'include_pods_in_rss');
