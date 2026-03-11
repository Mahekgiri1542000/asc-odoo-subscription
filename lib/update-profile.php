<?php
if (!defined('ABSPATH')) exit;

add_action('init', 'asc_register_update_profile_shortcode');

add_action('admin_post_nopriv_asc_reset_password', 'asc_handle_reset_password_form');
add_action('admin_post_asc_reset_password', 'asc_handle_reset_password_form');
add_action('admin_post_nopriv_asc_update_profile', 'asc_handle_update_profile_form');
add_action('admin_post_asc_update_profile', 'asc_handle_update_profile_form');

function asc_register_update_profile_shortcode() {
    add_shortcode('asc_update_profile', 'asc_render_update_profile');
}

function asc_render_update_profile() {
    if (!is_user_logged_in()) {
        wp_redirect(home_url());
        return false;
    }

    ob_start();
    include plugin_dir_path(__FILE__) . '../views/update-profile.php';
    return ob_get_clean();
}

function asc_handle_update_profile_form() {
    if (
        isset($_POST['asc_update_profile_submit']) &&
        wp_verify_nonce($_POST['asc_update_profile_nonce'], 'asc_update_profile_action')
    ) {
        $user_id = get_current_user_id();

        $first_name = sanitize_text_field($_POST['first_name']);
        $last_name  = sanitize_text_field($_POST['last_name']);

        wp_update_user([
            'ID'         => $user_id,
            'first_name' => $first_name,
            'last_name'  => $last_name,
        ]);

        wp_redirect(add_query_arg('updated', 'true', wp_get_referer()));
        exit;
    }
}

function asc_handle_reset_password_form() {
    if (
        isset($_POST['asc_reset_password_submit']) &&
        wp_verify_nonce($_POST['asc_reset_password_nonce'], 'asc_reset_password_action')
    ) {
        $user_id = get_current_user_id();
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];

        // Basic validation
        if ($new_password !== $confirm_password || strlen($new_password) < 8) {
            wp_redirect(add_query_arg('password_error', 'true', wp_get_referer()));
            exit;
        }

        // Update password
        wp_set_password($new_password, $user_id);

        // Optionally re-login user after password change
        wp_set_auth_cookie($user_id);

        wp_redirect(add_query_arg('password_updated', 'true', wp_get_referer()));
        exit;
    }
}
