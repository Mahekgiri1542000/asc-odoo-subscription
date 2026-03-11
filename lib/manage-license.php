<?php
if (!defined('ABSPATH')) exit;

function asc_register_manage_license_shortcode() {
    add_shortcode('asc_manage_license', 'asc_render_manage_license');
}
add_action('init', 'asc_register_manage_license_shortcode');

function asc_render_manage_license() {
    if ( ! is_user_logged_in() ) {
        wp_redirect( home_url() );
        exit;
    }

    $result = get_user_license_keys();
    $licenses = $result['data'];
    $total_licenses = $result['total_items'];

    ob_start();
    include plugin_dir_path( __FILE__ ) . '../views/manage-license.php';
    return ob_get_clean();
}


function get_user_license_keys( $order_str = '`lk`.`id` DESC', $limit_from = 0, $per_page = 10 ) {
    global $wpdb;

    if ( ! defined('SLM_TBL_LICENSE_KEYS') || ! defined('SLM_TBL_LIC_DOMAIN') ) {
        return [
            'data' => [],
            'total_items' => 0,
        ];
    }

    $license_table = SLM_TBL_LICENSE_KEYS;
	$domain_table  = SLM_TBL_LIC_DOMAIN;

    // Get current user ID
    $current_user_id = get_current_user_id();
    if ( ! $current_user_id ) {
        return [
            'data' => [],
            'total_items' => 0,
        ];
    }

    // Build the SELECT and FROM part with WHERE filter
    $after_select = "FROM `$license_table` `lk`
        LEFT JOIN `$domain_table` `rd`
        ON `lk`.`id` = `rd`.`lic_key_id`
        WHERE `lk`.`user_ref` = $current_user_id";

    $after_query = "GROUP BY `lk`.`id`
        ORDER BY $order_str
        LIMIT $limit_from, $per_page";

    // Full data query
    $q = "SELECT `lk`.*,
            CONCAT( COUNT(`rd`.`lic_key_id`), '/', `lk`.`max_allowed_domains` ) AS `max_allowed_domains`
            $after_select
            $after_query";

    $data = $wpdb->get_results( $q, ARRAY_A );

    // Query to count total distinct licenses
    $found_rows_q = "SELECT COUNT(DISTINCT `lk`.`id`) $after_select";
    $total_items = intval( $wpdb->get_var( $found_rows_q ) );

    // Return results
    return [
        'data' => $data,
        'total_items' => $total_items,
    ];
}
