<?php
/**
 * Title: Hide Flat Rate when Free Shipping is Available
 * Author: Christos Kanotidis
 * Version: 1.0
 * Usage: Hides the flat rate shipping method when free shipping is available.
 */

add_filter( 'woocommerce_package_rates', 'hide_flat_rate_when_free_shipping_available', 10, 2 );
function hide_flat_rate_when_free_shipping_available( $rates, $package ) {
    // Check if free shipping is available
    $free_shipping_available = false;
    foreach ( $rates as $rate_id => $rate ) {
        if ( 'free_shipping' === $rate->method_id ) {
            $free_shipping_available = true;
            break;
        }
    }

    // If free shipping is available, remove flat rate
    if ( $free_shipping_available ) {
        foreach ( $rates as $rate_id => $rate ) {
            if ( 'flat_rate' === $rate->method_id ) {
                unset( $rates[ $rate_id ] );
            }
        }
    }

    return $rates;
}
