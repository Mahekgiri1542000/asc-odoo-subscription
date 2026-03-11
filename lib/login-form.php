<?php
if (!defined('ABSPATH')) exit;

function asc_render_login_form() {
    ob_start();

    if (isset($_GET['login']) && $_GET['login'] === 'failed') {
        echo '<p class="asc-error">Invalid email or password.</p>';
    }

    if (is_user_logged_in()) {
        wp_redirect(asc_get_plugin_page('licenses'));
        exit;
    }

    include plugin_dir_path(__FILE__) . '../views/login-form.php';
    return ob_get_clean();
}
add_shortcode('asc_login_form', 'asc_render_login_form');

function asc_handle_login_form() {
    if (!isset($_POST['asc_login_nonce']) || !wp_verify_nonce($_POST['asc_login_nonce'], 'asc_login_action')) {
        wp_redirect(asc_get_plugin_page('login') . '?login=failed');
        exit;
    }

    $creds = array(
        'user_login'    => sanitize_email($_POST['email']),
        'user_password' => $_POST['password'],
        'remember'      => true
    );

    $user = wp_signon($creds, false);

    if (is_wp_error($user)) {
        wp_redirect(asc_get_plugin_page('login') . '?login=failed');
        exit;
    }

    wp_redirect(asc_get_plugin_page('licenses'));
    exit;
}
add_action('admin_post_nopriv_asc_login', 'asc_handle_login_form');
