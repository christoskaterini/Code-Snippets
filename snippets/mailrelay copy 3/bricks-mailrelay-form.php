<?php
/**
 * Title: Mailrelay Form Template for Bricks Builder
 * Author: Christos Kanotidis
 * Version: 1.0
 * Usage: Configure a specific Bricks Form to sync with Mailrelay.
 * Requires the "bricks-mailrelay-engine.php" snippet to be active.
 */

add_action('bricks/form/custom_action', function ($form) {

    // ==========================================
    // 1. MAILRELAY CONFIGURATION
    // ==========================================
    $mr_api_key = 'MY-API-KEY'; // Your API Key
    $mr_api_server = 'https://MY-DOMAIN.ipzmarketing.com/api/v1'; // e.g.:'https://YOUR-DOMAIN.ipzmarketing.com/api/v1'
    $mr_status = 'active'; // 'active' (subscribed) or 'inactive' (unsubscribed)
    $mr_group_ids = [1]; // If the Group URL is .../admin/groups/1, the ID is 1. Multiple groups: [1, 5, 10]

    // ==========================================
    // 2. BRICKS FORM SETTINGS
    // ==========================================
    /**
     * Copy the 6-character IDs from Bricks Builder.
     * The code automatically handles the "form-field-" prefix.
     */
    $bricks_form_id = 'xxxxxx'; // The Form element ID (e.g. 'mqvptp')
    $bricks_email_id = 'yyyyyy'; // REQUIRED: The Email field ID (e.g. 'mqvptp')

    /**
     * STANDARD FIELDS MAPPING
     * Left side: Mailrelay API field name (Do not change)
     * Right side: Your Bricks Field ID (e.g. 'mqvptp')
     */
    $std_fields = [
        'name' => 'zzzzzz', // ID of Subscriber Full Name (e.g. 'mqvptp')
        'sms_phone' => '', // ID of Phone number (e.g. 'mqvptp')
        'whatsapp_phone' => '', // ID of WhatsApp number (e.g. 'mqvptp')
        'address' => '', // ID of Address (e.g. 'mqvptp')
        'city' => '', // ID of City (e.g. 'mqvptp')
        'state' => '', // ID of State (e.g. 'mqvptp')
        'country' => '', // ID of country, 2-letter code (e.g. 'GR', 'US')
        'birthday' => '', // ID of birthday, Format: YYYY-MM-DD
        'website' => '', // ID of website (e.g. 'mqvptp')
    ];

    /**
     * CUSTOM FIELDS MAPPING
     * Use this if you have fields in Mailrelay that are not in the list above.
     * Left side: The "tag_name" or "slug" from Mailrelay Custom Fields.
     * Right side: Your Bricks Field ID.
     */
    $custom_fields_mapping = [
        // 'company' => '123456',
    ];

    // ==========================================
    // 3. EXECUTION (Logic) - DO NOT EDIT BELOW
    // ==========================================

    if ($form->get_id() !== $bricks_form_id) {
        return;
    }

    $all_fields = $form->get_fields();

    /**
     * Smart Field Finder
     * Checks for the ID with and without the "form-field-" prefix
     */
    $get_val = function ($id) use ($all_fields) {
        if (empty($id))
            return '';

        // Try exact ID (some snippet managers might pre-prefix)
        if (isset($all_fields[$id]))
            return $all_fields[$id];

        // Try with standard Bricks prefix
        $prefixed = 'form-field-' . $id;
        return $all_fields[$prefixed] ?? '';
    };

    $subscriber_data = [
        'email' => $get_val($bricks_email_id),
        'status' => $mr_status,
    ];

    if (empty($subscriber_data['email'])) {
        error_log("Mailrelay Error: Email field ID ($bricks_email_id) not found in submission.");
        return;
    }

    // Process Standard Fields
    foreach ($std_fields as $mr_key => $bricks_id) {
        $val = $get_val($bricks_id);
        if (!empty($val) || $val === '0') {
            $subscriber_data[$mr_key] = $val;
        }
    }

    // Process Custom Fields
    $custom_fields = [];
    foreach ($custom_fields_mapping as $mr_slug => $bricks_id) {
        $val = $get_val($bricks_id);
        if (!empty($val) || $val === '0') {
            $custom_fields[$mr_slug] = $val;
        }
    }

    // Call the Engine function
    if (function_exists('mailrelay_v3_sync_contact')) {
        mailrelay_v3_sync_contact(
            $subscriber_data,
            $custom_fields,
            $mr_group_ids,
            $mr_api_server,
            $mr_api_key
        );
    }

}, 10, 1);
