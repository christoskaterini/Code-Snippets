<?php
/**
 * Title: Mailrelay API v3 Engine for Bricks Builder
 * Author: Christos Kanotidis
 * Version: 1.0
 * Usage: Provides core functionality to sync contacts to Mailrelay.
 * Handles "Upsert" logic: Checks if contact exists, then creates or updates.
 */

if (!function_exists('mailrelay_v3_sync_contact')) {
    /**
     * Send contact data to Mailrelay API v3 (Upsert Logic)
     *
     * @param array  $subscriber_data  Array containing email, name, sms_phone, etc.
     * @param array  $custom_fields    Key/Value pairs for custom fields
     * @param array  $group_ids        Array of Group IDs to join
     * @param string $api_server       Mailrelay API URL
     * @param string $api_key          Mailrelay X-AUTH-TOKEN
     * @return array|WP_Error          Response from API
     */
    function mailrelay_v3_sync_contact($subscriber_data, $custom_fields, $group_ids, $api_server, $api_key)
    {
        $email = $subscriber_data['email'] ?? '';

        if (empty($email) || empty($api_server) || empty($api_key)) {
            error_log('Mailrelay Engine Error: Missing Email, Server URL, or API Key.');
            return false;
        }

        $api_server = rtrim($api_server, '/');

        // 1. Check if subscriber exists by email
        $search_url = "{$api_server}/subscribers?email=" . urlencode($email);

        $search_response = wp_remote_get($search_url, [
            'headers' => [
                'X-AUTH-TOKEN' => $api_key,
                'Content-Type' => 'application/json',
            ],
        ]);

        $subscriber_id = null;
        if (!is_wp_error($search_response)) {
            $data = json_decode(wp_remote_retrieve_body($search_response), true);
            if (!empty($data) && is_array($data)) {
                foreach ($data as $sub) {
                    if (strtolower($sub['email'] ?? '') === strtolower($email)) {
                        $subscriber_id = $sub['id'];
                        break;
                    }
                }
            }
        }

        // 2. Prepare Payload (Merge standard fields and group IDs)
        $body = array_merge([
            'status' => 'active', // Default to active
            'group_ids' => array_map('intval', (array) $group_ids),
        ], $subscriber_data);

        // Add custom fields if provided
        if (!empty($custom_fields)) {
            $body['custom_fields'] = $custom_fields;
        }

        // 3. Create (POST) or Update (PATCH)
        if ($subscriber_id) {
            $endpoint = "{$api_server}/subscribers/{$subscriber_id}";
            $method = 'PATCH';
        } else {
            $endpoint = "{$api_server}/subscribers";
            $method = 'POST';
        }

        $response = wp_remote_request($endpoint, [
            'method' => $method,
            'timeout' => 15,
            'headers' => [
                'X-AUTH-TOKEN' => $api_key,
                'Content-Type' => 'application/json',
            ],
            'body' => json_encode($body),
            'data_format' => 'body',
        ]);

        // Logging
        if (is_wp_error($response)) {
            error_log('Mailrelay API Connection Error: ' . $response->get_error_message());
        } else {
            $code = wp_remote_retrieve_response_code($response);
            if ($code >= 200 && $code < 300) {
                error_log("Mailrelay API Success ($code): " . ($subscriber_id ? "Updated" : "Created") . " contact $email.");
            } else {
                error_log("Mailrelay API Error ($code): " . wp_remote_retrieve_body($response));
            }
        }

        return $response;
    }
}
