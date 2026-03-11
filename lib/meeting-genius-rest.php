<?php
/**
 * Meeting Genius REST API Endpoints
 * 
 * Provides REST API endpoints for Meeting Genius integration:
 * - /wp-json/asc/v1/app-callback - Receives callbacks from Meeting Genius
 * 
 * @package ASC_Odoo_Subscription
 */

if (!defined('ABSPATH')) exit;

/**
 * Register REST API routes
 */
function asc_meeting_genius_register_rest_routes() {
    register_rest_route('asc/v1', '/app-callback', [
        'methods' => 'POST',
        'callback' => 'asc_meeting_genius_app_callback',
        'permission_callback' => 'asc_meeting_genius_verify_callback_permission',
        'args' => [
            'id' => [
                'required' => true,
                'type' => 'string',
                'sanitize_callback' => 'sanitize_text_field',
                'description' => 'The user/app ID from Meeting Genius',
            ],
            'name' => [
                'required' => false,
                'type' => 'string',
                'sanitize_callback' => 'sanitize_text_field',
                'description' => 'The user name from Meeting Genius',
            ],
        ],
    ]);

    // Additional endpoint to get user status
    register_rest_route('asc/v1', '/user-mg-status/(?P<user_id>\d+)', [
        'methods' => 'GET',
        'callback' => 'asc_meeting_genius_get_user_status_endpoint',
        'permission_callback' => 'asc_meeting_genius_verify_admin_permission',
        'args' => [
            'user_id' => [
                'required' => true,
                'type' => 'integer',
                'sanitize_callback' => 'absint',
            ],
        ],
    ]);
}
add_action('rest_api_init', 'asc_meeting_genius_register_rest_routes');

/**
 * Verify callback permission
 * 
 * TODO: Implement proper authentication when you have the API key
 * For now, we accept requests but log them for review
 */
function asc_meeting_genius_verify_callback_permission(WP_REST_Request $request) {
    $config = get_option('asc_meeting_genius_config', []);
    
    // In simulation mode, allow all requests for testing
    if (!empty($config['simulation_mode'])) {
        return true;
    }

    // Check for API key in header if configured
    if (!empty($config['callback_secret'])) {
        $provided_secret = $request->get_header('X-MG-Callback-Secret');
        if ($provided_secret !== $config['callback_secret']) {
            error_log('Meeting Genius callback: Invalid callback secret provided');
            return new WP_Error(
                'rest_forbidden',
                'Invalid callback secret',
                ['status' => 403]
            );
        }
    }

    return true;
}

/**
 * Verify admin permission for status endpoint
 */
function asc_meeting_genius_verify_admin_permission(WP_REST_Request $request) {
    return current_user_can('manage_options');
}

/**
 * Handle app callback from Meeting Genius
 * 
 * Endpoint: POST /wp-json/asc/v1/app-callback
 * 
 * Expected payload:
 * {
 *   "id": "meeting_genius_user_id",
 *   "name": "User Name",
 *   ... other fields as needed
 * }
 * 
 * @param WP_REST_Request $request
 * @return WP_REST_Response|WP_Error
 */
function asc_meeting_genius_app_callback(WP_REST_Request $request) {
    $config = get_option('asc_meeting_genius_config', []);
    
    // Get parameters from request
    $mg_id = $request->get_param('id');
    $name = $request->get_param('name');
    
    // Get all parameters for logging/processing
    $all_params = $request->get_params();
    
    // Log the callback for debugging
    error_log('Meeting Genius Callback Received: ' . wp_json_encode($all_params));

    // Find user by Meeting Genius App ID
    $users = get_users([
        'meta_key' => 'asc_meeting_genius_app_id',
        'meta_value' => $mg_id,
        'number' => 1,
    ]);

    if (empty($users)) {
        // User not found - this might be okay depending on the callback type
        error_log("Meeting Genius Callback: No user found with App ID: {$mg_id}");
        
        return new WP_REST_Response([
            'success' => true,
            'message' => 'Callback received, but no matching user found',
            'received' => [
                'id' => $mg_id,
                'name' => $name,
            ],
        ], 200);
    }

    $user = $users[0];

    // Process the callback - update user data if needed
    $updated_data = [];

    // Update name if provided and different
    if (!empty($name) && $name !== $user->display_name) {
        wp_update_user([
            'ID' => $user->ID,
            'display_name' => $name,
        ]);
        $updated_data['display_name'] = $name;
    }

    /*
     * TODO: Add additional callback processing here based on the actual
     * callback data structure from Meeting Genius
     * 
     * Example:
     * if (isset($all_params['status'])) {
     *     update_user_meta($user->ID, 'asc_meeting_genius_status', $all_params['status']);
     * }
     * 
     * if (isset($all_params['subscription_tier'])) {
     *     update_user_meta($user->ID, 'asc_meeting_genius_tier', $all_params['subscription_tier']);
     * }
     */

    // Store callback in transient for debugging (in simulation mode)
    if (!empty($config['simulation_mode'])) {
        $callbacks = get_transient('asc_mg_callbacks') ?: [];
        $callbacks[] = [
            'timestamp' => current_time('mysql'),
            'params' => $all_params,
            'user_id' => $user->ID,
            'user_email' => $user->user_email,
        ];
        // Keep last 20 callbacks
        $callbacks = array_slice($callbacks, -20);
        set_transient('asc_mg_callbacks', $callbacks, DAY_IN_SECONDS);
    }

    return new WP_REST_Response([
        'success' => true,
        'message' => 'Callback processed successfully',
        'user_id' => $user->ID,
        'updated' => $updated_data,
    ], 200);
}

/**
 * Get user's Meeting Genius status via REST API
 * 
 * Endpoint: GET /wp-json/asc/v1/user-mg-status/{user_id}
 */
function asc_meeting_genius_get_user_status_endpoint(WP_REST_Request $request) {
    $user_id = $request->get_param('user_id');
    
    $user = get_userdata($user_id);
    if (!$user) {
        return new WP_Error('user_not_found', 'User not found', ['status' => 404]);
    }

    $app_id = asc_get_user_mg_app_id($user_id);
    
    if (empty($app_id)) {
        return new WP_REST_Response([
            'success' => true,
            'registered' => false,
            'message' => 'User is not registered with Meeting Genius',
        ], 200);
    }

    // Get status from Meeting Genius API
    $api = asc_meeting_genius_api();
    $status = $api->get_user_status($app_id);

    return new WP_REST_Response([
        'success' => true,
        'registered' => true,
        'app_id' => $app_id,
        'type' => asc_get_user_mg_type($user_id),
        'mg_status' => $status,
    ], 200);
}

/**
 * Admin page to view callback logs (in simulation mode)
 */
function asc_meeting_genius_render_callback_logs() {
    $config = get_option('asc_meeting_genius_config', []);
    
    if (empty($config['simulation_mode'])) {
        echo '<p>Callback logs are only available in Simulation Mode.</p>';
        return;
    }

    $callbacks = get_transient('asc_mg_callbacks') ?: [];

    if (empty($callbacks)) {
        echo '<p>No callbacks received yet.</p>';
        return;
    }

    echo '<table class="wp-list-table widefat fixed striped">';
    echo '<thead><tr><th>Timestamp</th><th>User</th><th>Parameters</th></tr></thead>';
    echo '<tbody>';
    
    foreach (array_reverse($callbacks) as $callback) {
        echo '<tr>';
        echo '<td>' . esc_html($callback['timestamp']) . '</td>';
        echo '<td>' . esc_html($callback['user_email'] ?? 'Unknown') . ' (ID: ' . esc_html($callback['user_id'] ?? 'N/A') . ')</td>';
        echo '<td><code>' . esc_html(wp_json_encode($callback['params'])) . '</code></td>';
        echo '</tr>';
    }
    
    echo '</tbody></table>';
}
