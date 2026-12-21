<?php
/**
 * Title: EmailOctopus Form Template (Pro Version)
 * Author: Christos Kanotidis
 * Version: 1.0
 * Usage: Handles "form-field-" prefix automatically!
 * Supports Tags for easy Segmentation.
 * Requires the "EmailOctopus API Engine" snippet.
 */

add_action('bricks/form/custom_action', function ($form) {

    // ==========================================
    // 1. EMAILOCTOPUS SETTINGS
    // ==========================================
    $eo_api_key = 'ENTER_YOUR_API_KEY_HERE'; // Your EmailOctopus API v2 Key
    $eo_list_id = 'ENTER_YOUR_LIST_ID_HERE'; // Your EmailOctopus List ID (copy from url: /lists/MY_LIST_ID)
    $eo_status = 'subscribed'; // Options: 'subscribed' or 'pending' (double opt-in)
    $eo_tags = ['Website Form']; // OPTIONAL: Add tags for segmentation (e.g. ['VIP', 'Newsletter'])

    // ==========================================
    // 2. BRICKS BUILDER SETTINGS
    // ==========================================
    $bricks_form_id = 'xxxxxx'; // Form ID (example:'xxxxxx')
    $bricks_email_id = 'yyyyyy'; // Just the ID (No prefix needed!) (example: '123456')

    /**
     * FIELD MAPPING
     * Empty fields will be ignored
     */
    $field_mapping = [
        'FirstName' => 'zzzzzz', // Just the ID! (example: '123456')
        'LastName' => '',
        'Phone' => '',
        'Address' => '',
        // Add more fields if needed
    ];

    // ==========================================
    // 3. EXECUTION (Logic) - DO NOT EDIT BELOW
    // ==========================================

    if ($form->get_id() !== $bricks_form_id) {
        return;
    }

    $all_fields = $form->get_fields();

    // Helper: Find value with or without "form-field-" prefix
    $get_bricks_value = function ($id) use ($all_fields) {
        if (empty($id))
            return '';
        if (isset($all_fields[$id]))
            return $all_fields[$id];

        $prefixed = 'form-field-' . $id;
        return $all_fields[$prefixed] ?? '';
    };

    $email_val = $get_bricks_value($bricks_email_id);

    if (empty($email_val)) {
        error_log("EO Error: Email field ID ($bricks_email_id) not found in submission.");
        return;
    }

    // Process mapped fields
    $subscriber_fields = [];
    foreach ($field_mapping as $eo_tag => $bricks_id) {
        $val = $get_bricks_value($bricks_id);
        if (!empty($val) || $val === '0') {
            $subscriber_fields[$eo_tag] = $val;
        }
    }

    // Call the Engine function
    if (function_exists('eo_v2_upsert_contact')) {
        eo_v2_upsert_contact(
            $email_val,
            $subscriber_fields,
            $eo_list_id,
            $eo_api_key,
            $eo_status,
            $eo_tags
        );
    }

}, 10, 1);
