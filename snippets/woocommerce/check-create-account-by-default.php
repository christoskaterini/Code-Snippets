<?php
/**
 * Title: Check Create Account by Default
 * Author: Christos Kanotidis
 * Version: 1.0
 * Usage: Checks the "Create an account?" checkbox by default on the checkout page.
 */

add_filter('woocommerce_create_account_default_checked', '__return_true');
