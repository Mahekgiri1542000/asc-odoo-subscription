<?php

if (!defined('ABSPATH')) exit; // Exit if accessed directly

function asc_odoo_subscription_enqueue_stylesheet() {
    wp_enqueue_style(
        'asc-purchase-form-style',
        plugin_dir_url(__FILE__) . 'assets/styles.css',
        [],
        '1.0.0'
    );
}

add_action('wp_head', 'asc_odoo_subscription_enqueue_stylesheet');