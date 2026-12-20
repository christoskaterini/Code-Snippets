<?php
/**
 * Title: Auto Update Cart on Quantity Change
 * Author: Christos Kanotidis
 * Version: 1.0
 * Usage: Automatically updates the WooCommerce cart when the quantity is changed.
 */

// 1. Enqueue the JavaScript
add_action('wp_footer', 'auto_update_cart_script');
function auto_update_cart_script()
{
    if (is_cart())
	{
        ?>
        <script>
        jQuery(document).ready(function($) {
            $('body').on('change', 'input.qty', function() {
                setTimeout(function() {
                    $('button[name="update_cart"]').prop('disabled', false).trigger('click');
                }, 500);
            });
        });
        </script>
        <?php
    }
}

// 2. Add the CSS via wp_head
add_action('wp_head', 'hide_update_cart_button');
function hide_update_cart_button() {
    if (is_cart()) {
        ?>
        <style>
        button[name="update_cart"] {
            display: none !important;
        }
        </style>
        <?php
    }
}
