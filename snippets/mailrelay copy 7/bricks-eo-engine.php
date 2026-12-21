<?php
/**
 * Title: EmailOctopus API v2 Engine
 * Author: Christos Kanotidis
 * Version: 1.0
 * Usage: Create a new snippet in Fluent Snippets (e.g., "EO Engine") and paste this code.
 * This provides the core functionality to all other snippets.
 */

if (!function_exists('eo_v2_upsert_contact')) {
    /**
     * Reusable function to send data to EmailOctopus API v2
     *
     * @param string $email           Contact email
     * @param array  $fields          Key/Value pairs (EO Tags => Form Values)
     * @param string $list_id         EmailOctopus List ID
     * @param string $api_key         EmailOctopus API v2 Key (Bearer)
     * @param string $status          'subscribed' or 'pending'
     * @return array|WP_Error         Response from wp_remote_request
     */
    function eo_v2_upsert_contact($email, $fields, $list_id, $api_key, $status = 'subscribed', $tags = [])
    {
        if (empty($email) || empty($list_id) || empty($api_key)) {
            error_log('EO Engine Error: Missing required parameters (Email, List ID, or API Key).');
            return false;
        }

        $endpoint = "https://api.emailoctopus.com/lists/{$list_id}/contacts";

        // Filter out empty fields (prevents overwriting valid data with nulls)
        $filtered_fields = array_filter($fields, function ($value) {
            return !empty($value) || $value === '0';
        });

        $body = [
            'email_address' => $email,
            'fields' => $filtered_fields,
            'status' => $status,
        ];

        // Add tags if provided
        if (!empty($tags)) {
            // THE FIX: For PUT (upsert), EmailOctopus expects tags as an object: ["tagName" => true]
            // We convert a simple array ['TagA', 'TagB'] into ['TagA' => true, 'TagB' => true]
            $tag_object = [];
            foreach ((array) $tags as $tag_name) {
                $tag_object[$tag_name] = true;
            }
            $body['tags'] = $tag_object;
        }

        $body_json = json_encode($body);

        // DEBUG: Log the request body (sensitive data)
        // error_log( 'EO API Request: ' . $body_json );

        $response = wp_remote_request($endpoint, [
            'method' => 'PUT',
            'timeout' => 15,
            'headers' => [
                'Content-Type' => 'application/json',
                'Authorization' => 'Bearer ' . $api_key,
            ],
            'body' => $body_json,
            'data_format' => 'body',
        ]);

        if (is_wp_error($response)) {
            error_log('EO API connection error: ' . $response->get_error_message());
        } else {
            $code = wp_remote_retrieve_response_code($response);
            $resp_body = wp_remote_retrieve_body($response);

            if ($code >= 200 && $code < 300) {
                error_log("EO API Success ($code): Contact upserted successfully.");
            } else {
                error_log("EO API Error ($code): " . $resp_body);
            }
        }

        return $response;
    }
}
