<?php
/**
 * ASC Plugin Configuration Validation
 * 
 * Handles configuration validation, error trapping, and admin notifications
 * to ensure the plugin is properly configured before use.
 * 
 * @package ASC_Odoo_Subscription
 */

if (!defined('ABSPATH')) exit;

/**
 * Get all required configuration fields and their status
 */
function asc_get_config_status() {
    $status = [
        'is_configured' => true,
        'missing_fields' => [],
        'warnings' => [],
    ];

    // Check License Config
    $license_fields = [
        'license_creation_key' => [
            'value' => asc_get_license_creation_key(),
            'label' => 'License Creation Key',
            'required' => true,
        ],
        'special_secret_key' => [
            'value' => asc_get_special_secret_key(),
            'label' => 'Special Secret Key',
            'required' => true,
        ],
        'license_server_url' => [
            'value' => asc_get_license_server_url(),
            'label' => 'License Server URL',
            'required' => true,
        ],
        'api_domain' => [
            'value' => asc_get_api_domain(),
            'label' => 'API Domain',
            'required' => true,
        ],
        'api_key' => [
            'value' => asc_get_api_key(),
            'label' => 'API Key',
            'required' => true,
        ],
        'product_name' => [
            'value' => asc_get_product_name(),
            'label' => 'Product Name',
            'required' => true,
        ],
        'product_code' => [
            'value' => asc_get_product_code(),
            'label' => 'Product Code',
            'required' => true,
        ],
        'product_id' => [
            'value' => asc_get_product_id(),
            'label' => 'Product ID',
            'required' => true,
        ],
    ];

    foreach ($license_fields as $key => $field) {
        if ($field['required'] && empty($field['value'])) {
            $status['missing_fields'][] = $field['label'];
            $status['is_configured'] = false;
        }
    }

    // Check Odoo Config
    $odoo_fields = [
        'odoo_url' => [
            'value' => asc_get_odoo_url(),
            'label' => 'Odoo URL',
            'required' => true,
        ],
        'odoo_db' => [
            'value' => asc_get_odoo_db(),
            'label' => 'Odoo Database',
            'required' => true,
        ],
        'odoo_username' => [
            'value' => asc_get_odoo_username(),
            'label' => 'Odoo Username',
            'required' => true,
        ],
        'odoo_api_key' => [
            'value' => asc_get_odoo_api_key(),
            'label' => 'Odoo API Key',
            'required' => true,
        ],
    ];

    foreach ($odoo_fields as $key => $field) {
        if ($field['required'] && empty($field['value'])) {
            $status['missing_fields'][] = $field['label'];
            $status['is_configured'] = false;
        }
    }

    // Check Page Config (warnings, not required)
    $pages = get_option('asc_plugin_pages', []);
    $page_fields = ['login', 'licenses', 'success', 'cancellation', 'profile', 'download'];
    
    foreach ($page_fields as $page) {
        if (empty($pages[$page])) {
            $status['warnings'][] = ucfirst($page) . ' page not configured';
        }
    }

    return $status;
}

/**
 * Check if the plugin is properly configured
 */
function asc_is_plugin_configured() {
    $status = asc_get_config_status();
    return $status['is_configured'];
}

/**
 * Display admin notice if plugin is not configured
 */
function asc_admin_config_notice() {
    // Only show to admins
    if (!current_user_can('manage_options')) {
        return;
    }

    // Don't show on the settings page itself
    $screen = get_current_screen();
    if ($screen && $screen->id === 'settings_page_asc-plugin-settings') {
        return;
    }

    $status = asc_get_config_status();

    if (!$status['is_configured']) {
        $missing = implode(', ', $status['missing_fields']);
        $settings_url = admin_url('options-general.php?page=asc-plugin-settings&tab=license');
        ?>
        <div class="notice notice-error">
            <p>
                <strong>⚠️ ASC Odoo Subscription Plugin:</strong> 
                The plugin is not fully configured. Missing fields: <strong><?php echo esc_html($missing); ?></strong>
            </p>
            <p>
                <a href="<?php echo esc_url($settings_url); ?>" class="button button-primary">Complete Setup</a>
            </p>
        </div>
        <?php
    } elseif (!empty($status['warnings'])) {
        $warnings = implode(', ', $status['warnings']);
        $settings_url = admin_url('options-general.php?page=asc-plugin-settings&tab=pages');
        ?>
        <div class="notice notice-warning is-dismissible">
            <p>
                <strong>⚠️ ASC Odoo Subscription Plugin:</strong> 
                Some optional settings are not configured: <?php echo esc_html($warnings); ?>
            </p>
            <p>
                <a href="<?php echo esc_url($settings_url); ?>">Configure Pages</a>
            </p>
        </div>
        <?php
    }
}
add_action('admin_notices', 'asc_admin_config_notice');

/**
 * Validate API configuration before making requests
 * Returns an error message if invalid, or true if valid
 */
function asc_validate_api_config() {
    $api_domain = asc_get_api_domain();
    $api_key = asc_get_api_key();

    if (empty($api_domain)) {
        return 'API Domain is not configured. Please contact the administrator.';
    }

    if (empty($api_key)) {
        return 'API Key is not configured. Please contact the administrator.';
    }

    if (!filter_var($api_domain, FILTER_VALIDATE_URL)) {
        return 'API Domain is not a valid URL. Please contact the administrator.';
    }

    return true;
}

/**
 * Validate Odoo configuration before making requests
 */
function asc_validate_odoo_config() {
    $odoo_url = asc_get_odoo_url();
    $odoo_db = asc_get_odoo_db();
    $odoo_username = asc_get_odoo_username();
    $odoo_api_key = asc_get_odoo_api_key();

    if (empty($odoo_url)) {
        return 'Odoo URL is not configured. Please contact the administrator.';
    }

    if (empty($odoo_db)) {
        return 'Odoo Database is not configured. Please contact the administrator.';
    }

    if (empty($odoo_username)) {
        return 'Odoo Username is not configured. Please contact the administrator.';
    }

    if (empty($odoo_api_key)) {
        return 'Odoo API Key is not configured. Please contact the administrator.';
    }

    return true;
}

/**
 * Validate license configuration
 */
function asc_validate_license_config() {
    $license_key = asc_get_license_creation_key();
    $secret_key = asc_get_special_secret_key();
    $server_url = asc_get_license_server_url();

    if (empty($license_key)) {
        return 'License Creation Key is not configured. Please contact the administrator.';
    }

    if (empty($secret_key)) {
        return 'Special Secret Key is not configured. Please contact the administrator.';
    }

    if (empty($server_url)) {
        return 'License Server URL is not configured. Please contact the administrator.';
    }

    return true;
}

/**
 * Display a user-friendly error page
 */
function asc_display_error($title, $message, $show_back_link = true) {
    $html = '
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>' . esc_html($title) . '</title>
        <style>
            body {
                font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Oxygen-Sans, Ubuntu, Cantarell, "Helvetica Neue", sans-serif;
                background: #f0f0f1;
                margin: 0;
                padding: 20px;
                display: flex;
                justify-content: center;
                align-items: center;
                min-height: 100vh;
                box-sizing: border-box;
            }
            .error-container {
                background: #fff;
                border-radius: 8px;
                box-shadow: 0 2px 10px rgba(0,0,0,0.1);
                max-width: 500px;
                padding: 40px;
                text-align: center;
            }
            .error-icon {
                font-size: 64px;
                margin-bottom: 20px;
            }
            h1 {
                color: #1d2327;
                font-size: 24px;
                margin: 0 0 15px 0;
            }
            p {
                color: #50575e;
                font-size: 16px;
                line-height: 1.6;
                margin: 0 0 25px 0;
            }
            .back-link {
                display: inline-block;
                background: #2271b1;
                color: #fff;
                padding: 10px 25px;
                border-radius: 4px;
                text-decoration: none;
                font-size: 14px;
            }
            .back-link:hover {
                background: #135e96;
            }
            .error-code {
                background: #f0f0f1;
                border-radius: 4px;
                padding: 10px 15px;
                font-family: monospace;
                font-size: 13px;
                color: #d63638;
                margin-bottom: 25px;
            }
        </style>
    </head>
    <body>
        <div class="error-container">
            <div class="error-icon">⚠️</div>
            <h1>' . esc_html($title) . '</h1>
            <p>' . esc_html($message) . '</p>';
    
    if ($show_back_link) {
        $html .= '<a href="javascript:history.back()" class="back-link">← Go Back</a>';
    }
    
    $html .= '
        </div>
    </body>
    </html>';

    return $html;
}

/**
 * Safe wp_die replacement with better error display
 */
function asc_safe_error($message, $title = 'Error') {
    // Log the error
    error_log('ASC Plugin Error: ' . $message);
    
    // Display user-friendly error
    echo asc_display_error($title, $message);
    exit;
}

/**
 * Handle API errors gracefully
 */
function asc_handle_api_error($response, $context = 'API request') {
    if (is_wp_error($response)) {
        $error_message = $response->get_error_message();
        error_log("ASC Plugin - {$context} failed: " . $error_message);
        return "We couldn't complete your request. Please try again later.";
    }

    $code = wp_remote_retrieve_response_code($response);
    
    switch ($code) {
        case 401:
            error_log("ASC Plugin - {$context}: Authentication failed (401)");
            return "Authentication failed. Please contact the administrator.";
        case 403:
            error_log("ASC Plugin - {$context}: Access forbidden (403)");
            return "Access denied. Please contact the administrator.";
        case 404:
            error_log("ASC Plugin - {$context}: Resource not found (404)");
            return "The requested resource was not found. Please try again.";
        case 500:
        case 502:
        case 503:
            error_log("ASC Plugin - {$context}: Server error ({$code})");
            return "The server is temporarily unavailable. Please try again later.";
        default:
            if ($code >= 400) {
                error_log("ASC Plugin - {$context}: HTTP error ({$code})");
                return "An error occurred. Please try again later.";
            }
    }

    return null; // No error
}

/**
 * Check if shortcode can be rendered (configuration is valid)
 */
function asc_can_render_shortcode($type = 'all') {
    $errors = [];

    switch ($type) {
        case 'purchase':
        case 'all':
            $api_check = asc_validate_api_config();
            if ($api_check !== true) {
                $errors[] = $api_check;
            }
            $odoo_check = asc_validate_odoo_config();
            if ($odoo_check !== true) {
                $errors[] = $odoo_check;
            }
            break;
        case 'license':
            $license_check = asc_validate_license_config();
            if ($license_check !== true) {
                $errors[] = $license_check;
            }
            break;
    }

    if (!empty($errors)) {
        return [
            'can_render' => false,
            'errors' => $errors,
        ];
    }

    return ['can_render' => true];
}

/**
 * Render a configuration error message for shortcodes
 */
function asc_render_config_error($errors = []) {
    $message = 'This feature is temporarily unavailable.';
    
    if (current_user_can('manage_options')) {
        $message = 'Plugin configuration is incomplete. ';
        if (!empty($errors)) {
            $message .= implode(' ', $errors);
        }
        $settings_url = admin_url('options-general.php?page=asc-plugin-settings');
        $message .= ' <a href="' . esc_url($settings_url) . '">Configure Plugin</a>';
    }

    return '<div class="asc-error-notice" style="
        background: #fef7f1;
        border: 1px solid #f0b849;
        border-left: 4px solid #dba617;
        padding: 15px 20px;
        border-radius: 4px;
        margin: 20px 0;
        color: #6e4a00;
    ">
        <strong>⚠️ Notice:</strong> ' . wp_kses_post($message) . '
    </div>';
}

/**
 * Add dashboard widget for plugin status
 */
function asc_add_dashboard_widget() {
    if (!current_user_can('manage_options')) {
        return;
    }

    wp_add_dashboard_widget(
        'asc_plugin_status_widget',
        '🔌 ASC Odoo Subscription Status',
        'asc_render_dashboard_widget'
    );
}
add_action('wp_dashboard_setup', 'asc_add_dashboard_widget');

/**
 * Render dashboard widget content
 */
function asc_render_dashboard_widget() {
    $status = asc_get_config_status();
    $settings_url = admin_url('options-general.php?page=asc-plugin-settings');
    
    if ($status['is_configured']) {
        echo '<div style="color: #00a32a; margin-bottom: 10px;">
            <span style="font-size: 20px;">✅</span> 
            <strong>Plugin is configured and ready!</strong>
        </div>';
        
        if (!empty($status['warnings'])) {
            echo '<div style="color: #dba617; margin-bottom: 10px;">
                <strong>Warnings:</strong><br>';
            foreach ($status['warnings'] as $warning) {
                echo '• ' . esc_html($warning) . '<br>';
            }
            echo '</div>';
        }
    } else {
        echo '<div style="color: #d63638; margin-bottom: 15px;">
            <span style="font-size: 20px;">❌</span> 
            <strong>Plugin setup incomplete!</strong>
        </div>';
        
        echo '<div style="margin-bottom: 15px;">
            <strong>Missing configuration:</strong><br>';
        foreach ($status['missing_fields'] as $field) {
            echo '• ' . esc_html($field) . '<br>';
        }
        echo '</div>';
        
        echo '<a href="' . esc_url($settings_url) . '" class="button button-primary">Complete Setup</a>';
        return;
    }

    // Show quick stats if configured
    echo '<hr style="margin: 15px 0; border: 0; border-top: 1px solid #ddd;">';
    echo '<p><a href="' . esc_url($settings_url) . '">View All Settings →</a></p>';
}
