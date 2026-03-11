<?php
/**
 * Meeting Genius User Custom Fields
 * 
 * Adds custom user fields for Meeting Genius integration:
 * - Type (Dropdown): Personal or Corporate
 * - Company Name (Text): User's company name
 * - AppID (Text): Hidden field for Meeting Genius user ID
 * 
 * @package ASC_Odoo_Subscription
 */

if (!defined('ABSPATH')) exit;

/**
 * Check if Meeting Genius feature is enabled
 */
function asc_meeting_genius_is_enabled() {
    $config = get_option('asc_meeting_genius_config', []);
    return !empty($config['enabled']);
}

/**
 * Register user meta fields
 */
function asc_meeting_genius_register_user_meta() {
    register_meta('user', 'asc_meeting_genius_type', [
        'type' => 'string',
        'single' => true,
        'show_in_rest' => true,
        'sanitize_callback' => 'sanitize_text_field',
    ]);

    register_meta('user', 'asc_meeting_genius_app_id', [
        'type' => 'string',
        'single' => true,
        'show_in_rest' => true,
        'sanitize_callback' => 'sanitize_text_field',
    ]);

    register_meta('user', 'asc_meeting_genius_company_name', [
        'type' => 'string',
        'single' => true,
        'show_in_rest' => true,
        'sanitize_callback' => 'sanitize_text_field',
    ]);
}
add_action('init', 'asc_meeting_genius_register_user_meta');

/**
 * Add custom fields to user profile (admin view)
 */
function asc_meeting_genius_user_profile_fields($user) {
    if (!asc_meeting_genius_is_enabled()) {
        return;
    }

    $subscription_type = get_user_meta($user->ID, 'asc_meeting_genius_type', true);
    $company_name = get_user_meta($user->ID, 'asc_meeting_genius_company_name', true);
    $app_id = get_user_meta($user->ID, 'asc_meeting_genius_app_id', true);
    ?>
    <h3>Meeting Genius Settings</h3>
    <table class="form-table">
        <tr>
            <th><label for="asc_meeting_genius_type">Subscription Type</label></th>
            <td>
                <select name="asc_meeting_genius_type" id="asc_meeting_genius_type">
                    <option value="">— Select Type —</option>
                    <option value="Personal" <?php selected($subscription_type, 'Personal'); ?>>Personal</option>
                    <option value="Corporate" <?php selected($subscription_type, 'Corporate'); ?>>Corporate</option>
                </select>
                <p class="description">The user's subscription type for Meeting Genius.</p>
            </td>
        </tr>
        <tr>
            <th><label for="asc_meeting_genius_company_name">Company Name</label></th>
            <td>
                <input type="text" name="asc_meeting_genius_company_name" id="asc_meeting_genius_company_name" 
                       value="<?php echo esc_attr($company_name); ?>" class="regular-text" />
                <p class="description">The user's company name (optional for Personal, recommended for Corporate).</p>
            </td>
        </tr>
        <tr>
            <th><label for="asc_meeting_genius_app_id">Meeting Genius App ID</label></th>
            <td>
                <input type="text" name="asc_meeting_genius_app_id" id="asc_meeting_genius_app_id" 
                       value="<?php echo esc_attr($app_id); ?>" class="regular-text" readonly />
                <p class="description">The user's ID in the Meeting Genius system (automatically assigned).</p>
            </td>
        </tr>
    </table>
    <?php
}
add_action('show_user_profile', 'asc_meeting_genius_user_profile_fields');
add_action('edit_user_profile', 'asc_meeting_genius_user_profile_fields');

/**
 * Save custom fields when user profile is updated
 */
function asc_meeting_genius_save_user_profile_fields($user_id) {
    if (!asc_meeting_genius_is_enabled()) {
        return;
    }

    if (!current_user_can('edit_user', $user_id)) {
        return;
    }

    if (isset($_POST['asc_meeting_genius_type'])) {
        $type = sanitize_text_field($_POST['asc_meeting_genius_type']);
        if (in_array($type, ['Personal', 'Corporate', ''])) {
            update_user_meta($user_id, 'asc_meeting_genius_type', $type);
        }
    }

    if (isset($_POST['asc_meeting_genius_company_name'])) {
        $company_name = sanitize_text_field($_POST['asc_meeting_genius_company_name']);
        update_user_meta($user_id, 'asc_meeting_genius_company_name', $company_name);
    }

    // App ID can only be set programmatically, not via the form
    // This prevents manual tampering
}
add_action('personal_options_update', 'asc_meeting_genius_save_user_profile_fields');
add_action('edit_user_profile_update', 'asc_meeting_genius_save_user_profile_fields');

/**
 * Add custom columns to users list in admin
 */
function asc_meeting_genius_add_user_columns($columns) {
    if (!asc_meeting_genius_is_enabled()) {
        return $columns;
    }

    $columns['mg_type'] = 'MG Type';
    $columns['mg_company'] = 'MG Company';
    $columns['mg_app_id'] = 'MG App ID';
    return $columns;
}
add_filter('manage_users_columns', 'asc_meeting_genius_add_user_columns');

/**
 * Populate custom columns in users list
 */
function asc_meeting_genius_user_column_content($value, $column_name, $user_id) {
    if (!asc_meeting_genius_is_enabled()) {
        return $value;
    }

    switch ($column_name) {
        case 'mg_type':
            $type = get_user_meta($user_id, 'asc_meeting_genius_type', true);
            return $type ? esc_html($type) : '—';
        case 'mg_company':
            $company = get_user_meta($user_id, 'asc_meeting_genius_company_name', true);
            return $company ? esc_html($company) : '—';
        case 'mg_app_id':
            $app_id = get_user_meta($user_id, 'asc_meeting_genius_app_id', true);
            return $app_id ? '<code>' . esc_html($app_id) . '</code>' : '—';
    }
    return $value;
}
add_filter('manage_users_custom_column', 'asc_meeting_genius_user_column_content', 10, 3);

/**
 * Helper function to get user's Meeting Genius type
 */
function asc_get_user_mg_type($user_id = null) {
    if ($user_id === null) {
        $user_id = get_current_user_id();
    }
    return get_user_meta($user_id, 'asc_meeting_genius_type', true);
}

/**
 * Helper function to set user's Meeting Genius type
 */
function asc_set_user_mg_type($user_id, $type) {
    if (!in_array($type, ['Personal', 'Corporate'])) {
        return false;
    }
    return update_user_meta($user_id, 'asc_meeting_genius_type', $type);
}

/**
 * Helper function to get user's Meeting Genius App ID
 */
function asc_get_user_mg_app_id($user_id = null) {
    if ($user_id === null) {
        $user_id = get_current_user_id();
    }
    return get_user_meta($user_id, 'asc_meeting_genius_app_id', true);
}

/**
 * Helper function to set user's Meeting Genius App ID
 */
function asc_set_user_mg_app_id($user_id, $app_id) {
    return update_user_meta($user_id, 'asc_meeting_genius_app_id', sanitize_text_field($app_id));
}

/**
 * Helper function to get user's Meeting Genius Company Name
 */
function asc_get_user_mg_company_name($user_id = null) {
    if ($user_id === null) {
        $user_id = get_current_user_id();
    }
    return get_user_meta($user_id, 'asc_meeting_genius_company_name', true);
}

/**
 * Helper function to set user's Meeting Genius Company Name
 */
function asc_set_user_mg_company_name($user_id, $company_name) {
    return update_user_meta($user_id, 'asc_meeting_genius_company_name', sanitize_text_field($company_name));
}

/**
 * Register user with Meeting Genius when they complete registration
 * This hooks into the purchase form submission
 */
function asc_meeting_genius_register_new_user($user_id, $subscription_type) {
    if (!asc_meeting_genius_is_enabled()) {
        return;
    }

    $user = get_userdata($user_id);
    if (!$user) {
        return;
    }

    // Set the subscription type
    asc_set_user_mg_type($user_id, $subscription_type);

    // Register with Meeting Genius API
    $api = asc_meeting_genius_api();
    
    $response = $api->register_user([
        'email' => $user->user_email,
        'name' => $user->display_name,
        'first_name' => $user->first_name,
        'last_name' => $user->last_name,
        'type' => $subscription_type,
    ]);

    // Store debug output for footer display
    asc_meeting_genius_store_debug($api->get_debug_output());

    // If registration was successful, store the App ID
    if ($response['success'] && !empty($response['body']['id'])) {
        asc_set_user_mg_app_id($user_id, $response['body']['id']);
    }

    return $response;
}

/**
 * Sync user data with Meeting Genius when profile is updated
 */
function asc_meeting_genius_sync_user_on_update($user_id) {
    if (!asc_meeting_genius_is_enabled()) {
        return;
    }

    $app_id = asc_get_user_mg_app_id($user_id);
    if (empty($app_id)) {
        return; // User not registered with Meeting Genius
    }

    $user = get_userdata($user_id);
    if (!$user) {
        return;
    }

    $api = asc_meeting_genius_api();
    
    $response = $api->edit_user($app_id, [
        'email' => $user->user_email,
        'name' => $user->display_name,
        'first_name' => $user->first_name,
        'last_name' => $user->last_name,
        'type' => asc_get_user_mg_type($user_id),
    ]);

    // Store debug output for footer display
    asc_meeting_genius_store_debug($api->get_debug_output());

    return $response;
}
// Don't auto-sync on every profile update to avoid loops
// Call asc_meeting_genius_sync_user_on_update() manually when needed
