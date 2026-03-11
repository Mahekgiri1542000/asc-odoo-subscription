<?php
if (!defined('ABSPATH')) exit;

// Actions
add_action('admin_post_nopriv_asc_purchase_form', 'asc_handle_purchase_form_submission');
add_action('admin_post_asc_purchase_form', 'asc_handle_purchase_form_submission');

add_action('admin_post_nopriv_asc_purchase_key', 'asc_purchase_license_key');
add_action('admin_post_asc_purchase_key', 'asc_purchase_license_key');

function asc_register_purchase_form_shortcode() {
    add_shortcode('asc_purchase_form', 'asc_render_purchase_form');
}
add_action('init', 'asc_register_purchase_form_shortcode');

function asc_render_purchase_form() {
    // Check if plugin is properly configured
    $config_check = asc_can_render_shortcode('purchase');
    if (!$config_check['can_render']) {
        return asc_render_config_error($config_check['errors'] ?? []);
    }

    ob_start();
    include plugin_dir_path(__FILE__) . '../views/purchase-form.php';
    return ob_get_clean();
}

function asc_handle_purchase_form_submission() {
    if (
        isset($_POST['asc_purchase_form_submitted']) &&
        wp_verify_nonce($_POST['asc_purchase_nonce'], 'asc_purchase_action')
    ) {
        // Validate configuration before proceeding
        $api_check = asc_validate_api_config();
        if ($api_check !== true) {
            asc_safe_error($api_check, 'Configuration Error');
        }

        $odoo_check = asc_validate_odoo_config();
        if ($odoo_check !== true) {
            asc_safe_error($odoo_check, 'Configuration Error');
        }

        // Get API credentials safely
        $api_domain = asc_get_api_domain();
        $api_key = asc_get_api_key();

        $rest = new Rest_Library($api_domain, $api_key);

        if ( !$rest->authenticate() ) {
            asc_safe_error(
                'We could not connect to the payment system. Please try again later or contact support.',
                'Connection Error'
            );
        }

        $first_name = sanitize_text_field($_POST['first_name']);
        $last_name  = sanitize_text_field($_POST['last_name']);
        $email      = sanitize_email($_POST['email']);
        $password         = $_POST['password'];
        $confirm_password = $_POST['confirm_password'];

        // Get company name if provided
        $company_name = '';
        if (isset($_POST['company_name'])) {
            $company_name = sanitize_text_field($_POST['company_name']);
        }

        // Get subscription type if Meeting Genius is enabled
        $subscription_type = '';
        if (isset($_POST['subscription_type_hidden'])) {
            $subscription_type = sanitize_text_field($_POST['subscription_type_hidden']);
            if (!in_array($subscription_type, ['Personal', 'Corporate'])) {
                $subscription_type = 'Corporate';
            }
        }

        // ---------------------------------------------------------------
        // Dynamic tier & billing selection
        // ---------------------------------------------------------------
        $selected_tier_key = isset($_POST['selected_tier'])        ? sanitize_key($_POST['selected_tier'])        : 'starter';
        $billing_period    = isset($_POST['billing_period_hidden']) ? sanitize_key($_POST['billing_period_hidden']) : 'monthly';

        // Validate tier exists
        $tiers = asc_get_tiers();
        if (!isset($tiers[$selected_tier_key])) {
            $selected_tier_key = 'starter';
        }
        $selected_tier = $tiers[$selected_tier_key];

        // Block Enterprise — must go through sales, not the self-serve form
        if ($selected_tier['price_monthly'] <= 0) {
            asc_safe_error('Enterprise plans require a custom quote. Please contact our sales team.', 'Enterprise Plan');
        }
        $product_code  = $selected_tier['product_code'];
        $recurrence_id = $billing_period === 'annual'
            ? $selected_tier['recurrence_annual_id']
            : $selected_tier['recurrence_monthly_id'];

        if ($password !== $confirm_password) {
            asc_safe_error('The passwords you entered do not match. Please go back and try again.', 'Password Mismatch');
        }

        if (strlen($password) < 8) {
            asc_safe_error('Your password must be at least 8 characters long.', 'Password Too Short');
        }

        $username = strtolower($first_name . $last_name);
        $username = preg_replace('/\s+/', '', $username); // remove spaces

        if (email_exists($email)) {
            asc_safe_error('An account with this email address already exists. Please use a different email or login to your existing account.', 'Email Already Exists');
        }

        if (username_exists($username)) {
            $username .= rand(1000, 9999); // avoid collisions
        }

        $user_id = wp_create_user($username, $password, $email);

        if (is_wp_error($user_id)) {
            error_log('ASC Plugin - Failed to create user: ' . $user_id->get_error_message());
            asc_safe_error('We could not create your account. Please try again later.', 'Account Creation Failed');
        }

        wp_update_user([
            'ID' => $user_id,
            'first_name' => $first_name,
            'last_name' => $last_name,
            'display_name' => "$first_name $last_name",
            'role' => 'subscriber',
        ]);
        
        // Save company name if Meeting Genius is enabled
        if (function_exists('asc_meeting_genius_is_enabled') && asc_meeting_genius_is_enabled() && !empty($company_name)) {
            asc_set_user_mg_company_name($user_id, $company_name);
        }

        // Register with Meeting Genius if enabled
        if (function_exists('asc_meeting_genius_is_enabled') && asc_meeting_genius_is_enabled() && !empty($subscription_type)) {
            asc_meeting_genius_register_new_user($user_id, $subscription_type);
        }

        $subscription_response = asc_odoo_create_subscription($rest, $user_id, $first_name, $last_name, $email, $product_id, $product_code, $recurrence_id);
        
        if (!$subscription_response || empty($subscription_response['sub_id'])) {
            error_log('ASC Plugin - Failed to create subscription for user: ' . $user_id);
            asc_safe_error('We could not create your subscription. Please contact support.', 'Subscription Error');
        }
        
        $subscription_code = $subscription_response['sub_id'];
        $checkout_url = asc_odoo_fetch_checkout_url($rest, $subscription_code);

        if ( !$checkout_url ) {
            error_log('ASC Plugin - Failed to fetch checkout URL for subscription: ' . $subscription_code);
            asc_safe_error('We could not redirect you to the payment page. Please contact support.', 'Payment Error');
        }

        asc_create_license_key($user_id, $first_name, $last_name, $email);

        wp_redirect($checkout_url);
        exit;
    }
}

function asc_purchase_license_key() {
    // Validate configuration
    $api_check = asc_validate_api_config();
    if ($api_check !== true) {
        asc_safe_error($api_check, 'Configuration Error');
    }

    $user_id = get_current_user_id();
    
    if (!$user_id) {
        asc_safe_error('You must be logged in to purchase a license.', 'Authentication Required');
    }

    $user_info = get_userdata($user_id);
    $first_name = $user_info->first_name;
    $last_name = $user_info->last_name; 
    $email = $user_info->user_email;
    
    asc_odoo_checkout_process($user_id, $first_name, $last_name, $email);

    // We want the checkout to be completed correctly before creating the license key.
    $response = asc_create_license_key($user_id, $first_name, $last_name, $email, $txn_id='', $subscr_id='');

    $options = get_option('asc_plugin_pages', []);
    $manage_license_url = !empty( $options['licenses'] ) ? get_permalink( $options['licenses'] ) : '/';
    wp_redirect( $manage_license_url );
    exit;
}

function asc_odoo_checkout_process($user_id, $first_name, $last_name, $email) {
    // Validate configuration
    $api_check = asc_validate_api_config();
    if ($api_check !== true) {
        asc_safe_error($api_check, 'Configuration Error');
    }

    $api_domain = asc_get_api_domain();
    $api_key = asc_get_api_key();

    $rest = new Rest_Library($api_domain, $api_key);
    $subscription_code = "";

    if ( !$rest->authenticate() ) {
        asc_safe_error(
            'We could not connect to the payment system. Please try again later or contact support.',
            'Connection Error'
        );
    }

    $subscription_code = asc_odoo_create_subscription($rest, $user_id, $first_name, $last_name, $email);

    if ( !$subscription_code ) {
        asc_safe_error('We could not create your subscription. Please contact support.', 'Subscription Error');
    }

    $checkout_url = asc_odoo_fetch_checkout_url($rest, $subscription_code['sub_id']);

    if ( !$checkout_url ) {
        asc_safe_error('We could not redirect you to the payment page. Please contact support.', 'Payment Error');
    }

    wp_redirect($checkout_url);
    exit;
}

// Function to fetch the checkout URL
function asc_odoo_fetch_checkout_url($rest, $subscription_code) {
    $options = get_option('asc_plugin_pages', []);
    $product_name = asc_get_product_name();

    $checkout_data = [
        'successUrl' => !empty( $options['success'] ) ? get_permalink( $options['success'] ) : '/',
        'cancelUrl' => !empty( $options['cancellation'] ) ? get_permalink( $options['cancellation'] ) : '/', 
        'productName' => $product_name,
    ];

    $response = $rest->post("subscriptions/quotemagic/{$subscription_code}/checkout", $checkout_data);

    if ($response['success']) {
        return $response['body']['stripePaymentURL'];
    }

    return false;
}


function asc_odoo_create_subscription($rest, $user_id, $first_name, $last_name, $email, $product_id = 0, $product_code = '', $recurrence_id = 0) {
    $subscription = [];

    $partner_code = asc_odoo_create_partner($rest, $user_id, $first_name, $last_name, $email);

    // Fall back to plugin settings defaults if not passed in
    if (!$product_id)   $product_id        = asc_get_product_id();
    if (!$product_code) $product_code      = asc_get_product_code();
    if (!$recurrence_id) $recurrence_id    = asc_get_recurrence_code_id();

    $subscription_data = [
        'code' => 'QM-S-' . $user_id . '-' . date('YmdHis'),
        'partner' => [
            'code' => $partner_code,
        ],
        'recurrence' => [
            'code' => (string) $recurrence_id,
        ],
        'orderDate' => date("Y-m-d"),
        'subscriptionLines' => [
            [
                'product' => [
                    'code' => $product_code,
                    'id'   => $product_id,
                ],
                'quantity' => 1,
            ],
        ],
    ];

    // Send POST request to create subscription
    $response = $rest->post('subscriptions/quotemagic', $subscription_data);

    // Check response for success
    if ( $response['success'] ) {
        $subscription['code'] = $response['code'];
        $subscription['sub_id'] = $response['body']['partner']['code'];
    } else {
        error_log('ASC Plugin - Failed to create subscription: ' . print_r($response, true));
        return false;
    }

    return $subscription;
}

function asc_odoo_create_partner($rest, $user_id, $first_name, $last_name, $email) {
    $partner_code = 'QM-P-' . $user_id . date('Y');

    // Log partner code for debugging
    error_log("Partner Code: " . $partner_code);
    
    $partner_data = [
        'code' => $partner_code,
        'name' => $first_name . ' ' . $last_name,
        'email' => $email,
        'isCompany' => false,
    ];

    // Log the partner data for debugging
    error_log("Request Data: " . print_r($partner_data, true));

    $response = $rest->post('partners/quotemagic', $partner_data);

    // Check if the response is successful
    if ($response['success']) {
        return $response['body']['code'];
    } else {
        error_log('ASC Plugin - Failed to create partner: ' . print_r($response, true));
        asc_safe_error('We could not complete your registration. Please contact support.', 'Registration Error');
    }
}

function asc_create_license_key($user_id, $first_name, $last_name, $email, $txn_id='', $subscr_id='') {
    // Validate license configuration
    $license_check = asc_validate_license_config();
    if ($license_check !== true) {
        error_log('ASC Plugin - License config invalid: ' . $license_check);
        return false;
    }

    $license_creation_key = asc_get_license_creation_key();
    $license_server_url = asc_get_license_server_url();

    $api_params = array(
        'slm_action' => 'slm_create_new',
        'secret_key' => $license_creation_key,
        'first_name' => $first_name,
        'last_name' => $last_name,
        'email' => $email,
        'user_ref' => $user_id,
        'txn_id' => $txn_id,
        'subscr_id' => $subscr_id,
        'max_allowed_domains' => '1',
        'lic_status' => 'active',
        'date_created' => date("Y-m-d"),
        'date_expiry' => date('Y-m-d', strtotime('+1 year')),
    );
    
    $response = wp_remote_get(add_query_arg($api_params, $license_server_url), array('timeout' => 20, 'sslverify' => false));
    
    if (is_wp_error($response)){
        error_log('ASC Plugin - License creation failed: ' . $response->get_error_message());
        return false;
    }
    
    $license_data = json_decode(wp_remote_retrieve_body($response));

    return $license_data;
}
