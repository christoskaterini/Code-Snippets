<?php
/**
 * Title: Make Phone Number Required
 * Author: Christos Kanotidis
 * Version: 1.0
 * Usage: Makes the phone number field required in the checkout.
 */

add_filter('woocommerce_billing_fields', 'make_phone_field_required');
function make_phone_field_required($fields) {
    $fields['billing_phone']['required'] = true;
    return $fields;
}
