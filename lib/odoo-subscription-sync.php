<?php

class OdooSubscriptionSync {
    private $odoo_url;
    private $odoo_db;
    private $odoo_username;
    private $odoo_api_key;
    private $odoo;

    public function __construct() {
        $this->odoo_url = asc_get_odoo_url();
        $this->odoo_db = asc_get_odoo_db();
        $this->odoo_username = asc_get_odoo_username();
        $this->odoo_api_key = asc_get_odoo_api_key();

        // Bearer token eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9.eyJ1c2VyIjp7ImlkIjo3MzA2LCJuYW1lIjoiUXVvdGVNYWdpYyJ9LCJncm91cHMiOlt7ImlkIjoxLCJuYW1lIjoiUXVvdGVNYWdpYyBBUEkgVXNlcnMifV0sImNyZWF0ZV9kYXRlIjoiMjAyNS0wNC0xNFQxNzoyODoyOS4xNzczNTQifQ.AvNuf0M_r-Yf5M2nIn1Wbe0uCbOiX-hs_DxzAMq_sEE

        //$this->odoo = new Odoo($this->odoo_url, $this->odoo_db, $this->odoo_username, $this->odoo_api_key);

        add_action('init', [$this, 'check_user_subscription']);
        add_action('init', [$this, 'register_shortcodes']);

        add_action('rest_api_init', [$this, 'asc_odoo_register_trigger_endpoint']);
    }

    public function get_odoo_subscription($user_email) {
        $url = "{$this->odoo_url}/jsonrpc";
        
        $data = [
            'jsonrpc' => '2.0',
            'method' => 'call',
            'params' => [
                'service' => 'object',
                'method' => 'execute_kw',
                'args' => [
                    $this->odoo_db,
                    2,
                    $this->odoo_api_key,
                    'sale.subscription',
                    'search_read',
                    [[['partner_id.email', '=', $user_email]]],
                    ['fields' => ['id', 'stage_id']]
                ]
            ]
        ];

        $response = wp_remote_post($url, [
            'body' => json_encode($data),
            'headers' => ['Content-Type' => 'application/json']
        ]);

        if (is_wp_error($response)) return false;

        $body = json_decode(wp_remote_retrieve_body($response), true);
        return $body['result'] ?? [];
    }

    public function check_user_subscription() {
        if (!is_user_logged_in()) return;

        $user = wp_get_current_user();
        $subscriptions = $this->get_odoo_subscription($user->user_email);

        if (!empty($subscriptions)) {
            update_user_meta($user->ID, 'odoo_subscription_status', 'active');
        } else {
            update_user_meta($user->ID, 'odoo_subscription_status', 'inactive');
        }
    }

    public function get_odoo_products() {
        if (!$this->odoo) return [];
        $products = $this->odoo->getProducts();
        return is_array($products) ? $products : [];
    }
    
    public function display_odoo_products() {
        $products = $this->get_odoo_products();
    
        if (!$products) {
            return '<p>No products found.</p>';
        }
    
        $output = '<ul class="odoo-product-list">';
        foreach ($products as $product) {
            $output .= "<li>{$product['name']} - $" . number_format($product['list_price'], 2) . "</li>";
        }
        $output .= '</ul>';
    
        return $output;
    }
    
    public function register_shortcodes() {
        add_shortcode('odoo_products', [$this, 'display_odoo_products']);
    }
    
    public function asc_odoo_register_trigger_endpoint() {
        register_rest_route('asc-odoo/v1', '/license-trigger/(?P<action>[a-zA-Z0-9_-]+)', array(
            'methods'  => 'GET',
            'callback' => [$this, 'asc_odoo_license_trigger_handler'],
            'permission_callback' => '__return_true',
        ));
    }
    
    public function asc_odoo_license_trigger_handler(WP_REST_Request $request) {
        $action = $request->get_param('action');
        $params = $request->get_params();
        unset($params['action']);
    
        if ($action === 'add') {
            $data = array(
                'status' => 'success',
                'message' => 'Event triggered successfully',
                'timestamp' => current_time('mysql'),
                'received_action' => $action,
                'received_params' => $params,
            );

            $api_params = array(
                'slm_action' => 'slm_create_new',
                'secret_key' => asc_get_license_creation_key(),
                'first_name' => 'jason',
                'last_name' => 'doe',
                'email' => 'jason_doe@asccreative.com',
                'company_name' => 'XYZ',
                'txn_id' => 'ABC09432451342',
                'max_allowed_domains' => '1',
                'date_created' =>date("Y-m-d"),
                'date_expiry' =>'2026-01-01',
                'lic_status' => 'active',
            );

            $response = wp_remote_get(add_query_arg($api_params, asc_get_license_server_url()), array('timeout' => 20, 'sslverify' => false));

            if (is_wp_error($response)){
                echo "Unexpected Error! The query returned with an error.";
            }

            $license_data = json_decode(wp_remote_retrieve_body($response));
    
            var_dump($license_data);
    
            return new WP_REST_Response($data, 200);
        }
    
        return new WP_REST_Response(array('error' => 'Invalid action'), 400);
    }

}
