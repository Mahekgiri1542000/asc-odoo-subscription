<?php
/**
 * Meeting Genius API Library
 * 
 * This library handles communication with the Meeting Genius API (api.meetinggenius.com).
 * It includes simulation mode for development/testing without a real API key.
 * 
 * @package ASC_Odoo_Subscription
 */

if (!defined('ABSPATH')) exit;

class Meeting_Genius_API {
    private $api_url;
    private $api_key;
    private $simulation_mode;
    private $debug_output = [];

    public function __construct() {
        $config = get_option('asc_meeting_genius_config', []);
        
        $this->api_url = !empty($config['api_url']) ? rtrim($config['api_url'], '/') : 'https://api.meetinggenius.com';
        $this->api_key = !empty($config['api_key']) ? $config['api_key'] : '';
        $this->simulation_mode = !empty($config['simulation_mode']);
    }

    /**
     * Check if simulation mode is enabled
     */
    public function is_simulation_mode() {
        return $this->simulation_mode;
    }

    /**
     * Get the debug output for footer display
     */
    public function get_debug_output() {
        return $this->debug_output;
    }

    /**
     * Clear debug output
     */
    public function clear_debug_output() {
        $this->debug_output = [];
    }

    /**
     * Add debug entry
     */
    private function add_debug($endpoint, $method, $request_data, $response_data) {
        $this->debug_output[] = [
            'timestamp' => current_time('mysql'),
            'endpoint' => $endpoint,
            'method' => $method,
            'request' => $request_data,
            'response' => $response_data,
            'simulation' => $this->simulation_mode,
        ];
    }

    /**
     * Get HTTP headers for API requests
     */
    private function get_headers() {
        return [
            'Authorization' => 'Bearer ' . $this->api_key,
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
        ];
    }

    /**
     * Make a POST request to the API
     */
    private function post($endpoint, $data = []) {
        $url = $this->api_url . '/' . ltrim($endpoint, '/');

        if ($this->simulation_mode) {
            return $this->simulate_response($endpoint, 'POST', $data);
        }

        $response = wp_remote_post($url, [
            'headers' => $this->get_headers(),
            'body' => wp_json_encode($data),
            'timeout' => 30,
        ]);

        return $this->handle_response($response, $endpoint, 'POST', $data);
    }

    /**
     * Make a GET request to the API
     */
    private function get($endpoint, $params = []) {
        $url = $this->api_url . '/' . ltrim($endpoint, '/');

        if (!empty($params)) {
            $url = add_query_arg($params, $url);
        }

        if ($this->simulation_mode) {
            return $this->simulate_response($endpoint, 'GET', $params);
        }

        $response = wp_remote_get($url, [
            'headers' => $this->get_headers(),
            'timeout' => 30,
        ]);

        return $this->handle_response($response, $endpoint, 'GET', $params);
    }

    /**
     * Make a PUT request to the API
     */
    private function put($endpoint, $data = []) {
        $url = $this->api_url . '/' . ltrim($endpoint, '/');

        if ($this->simulation_mode) {
            return $this->simulate_response($endpoint, 'PUT', $data);
        }

        $response = wp_remote_request($url, [
            'method' => 'PUT',
            'headers' => $this->get_headers(),
            'body' => wp_json_encode($data),
            'timeout' => 30,
        ]);

        return $this->handle_response($response, $endpoint, 'PUT', $data);
    }

    /**
     * Handle API response
     */
    private function handle_response($response, $endpoint, $method, $request_data) {
        if (is_wp_error($response)) {
            $error_response = [
                'success' => false,
                'error' => $response->get_error_message(),
            ];
            $this->add_debug($endpoint, $method, $request_data, $error_response);
            return $error_response;
        }

        $code = wp_remote_retrieve_response_code($response);
        $body = json_decode(wp_remote_retrieve_body($response), true);

        $result = [
            'success' => $code >= 200 && $code < 300,
            'code' => $code,
            'body' => $body,
        ];

        $this->add_debug($endpoint, $method, $request_data, $result);
        return $result;
    }

    /**
     * Simulate API response for development/testing
     * 
     * TODO: Replace simulated responses with actual API responses when API key is available
     */
    private function simulate_response($endpoint, $method, $request_data) {
        // Simulated responses based on endpoint
        $simulated_response = [];

        switch (true) {
            case strpos($endpoint, 'register-user') !== false:
                $simulated_response = [
                    'success' => true,
                    'code' => 201,
                    'body' => [
                        'id' => 'sim_user_' . uniqid(),
                        'email' => $request_data['email'] ?? 'simulated@example.com',
                        'name' => $request_data['name'] ?? 'Simulated User',
                        'type' => $request_data['type'] ?? 'Personal',
                        'status' => 'active',
                        'created_at' => current_time('mysql'),
                        /* 
                         * TODO: Add actual API response structure here
                         * This is where you'll put the actual JSON structure from api.meetinggenius.com
                         * Example:
                         * 'app_id' => 'actual_app_id_from_response',
                         * 'subscription_tier' => 'actual_tier_from_response',
                         */
                    ],
                    'simulated' => true,
                ];
                break;

            case strpos($endpoint, 'edit-user') !== false:
                $simulated_response = [
                    'success' => true,
                    'code' => 200,
                    'body' => [
                        'id' => $request_data['id'] ?? 'sim_user_unknown',
                        'email' => $request_data['email'] ?? 'simulated@example.com',
                        'name' => $request_data['name'] ?? 'Simulated User',
                        'type' => $request_data['type'] ?? 'Personal',
                        'status' => 'active',
                        'updated_at' => current_time('mysql'),
                        /*
                         * TODO: Add actual API response structure here
                         * This is where you'll put the actual JSON structure from api.meetinggenius.com
                         */
                    ],
                    'simulated' => true,
                ];
                break;

            case strpos($endpoint, 'user-status') !== false:
                $simulated_response = [
                    'success' => true,
                    'code' => 200,
                    'body' => [
                        'id' => $request_data['id'] ?? 'sim_user_unknown',
                        'status' => 'active',
                        'subscription_active' => true,
                        'subscription_type' => 'Personal',
                        'last_login' => current_time('mysql'),
                        /*
                         * TODO: Add actual API response structure here
                         * This is where you'll put the actual JSON structure from api.meetinggenius.com
                         */
                    ],
                    'simulated' => true,
                ];
                break;

            default:
                $simulated_response = [
                    'success' => true,
                    'code' => 200,
                    'body' => [
                        'message' => 'Simulated response for endpoint: ' . $endpoint,
                        'request_data' => $request_data,
                        /*
                         * TODO: Add actual API response structure here
                         */
                    ],
                    'simulated' => true,
                ];
        }

        $this->add_debug($endpoint, $method, $request_data, $simulated_response);
        return $simulated_response;
    }

    /**
     * Register a new user with Meeting Genius
     * 
     * Endpoint: /api/register-user
     * 
     * @param array $user_data User data to register
     *   - email (required): User's email address
     *   - name (required): User's full name
     *   - type (required): Subscription type (Personal or Corporate)
     *   - first_name: User's first name
     *   - last_name: User's last name
     * 
     * @return array Response from the API
     */
    public function register_user($user_data) {
        $payload = [
            'email' => $user_data['email'] ?? '',
            'name' => $user_data['name'] ?? '',
            'first_name' => $user_data['first_name'] ?? '',
            'last_name' => $user_data['last_name'] ?? '',
            'type' => $user_data['type'] ?? 'Personal',
            /*
             * TODO: Add any additional fields required by api.meetinggenius.com/api/register-user
             * Example:
             * 'phone' => $user_data['phone'] ?? '',
             * 'company' => $user_data['company'] ?? '',
             */
        ];

        return $this->post('api/register-user', $payload);
    }

    /**
     * Edit an existing user in Meeting Genius
     * 
     * Endpoint: /api/edit-user
     * 
     * @param string $user_id The Meeting Genius user ID (AppID)
     * @param array $user_data Updated user data
     * 
     * @return array Response from the API
     */
    public function edit_user($user_id, $user_data) {
        $payload = [
            'id' => $user_id,
            'email' => $user_data['email'] ?? '',
            'name' => $user_data['name'] ?? '',
            'first_name' => $user_data['first_name'] ?? '',
            'last_name' => $user_data['last_name'] ?? '',
            'type' => $user_data['type'] ?? '',
            /*
             * TODO: Add any additional fields required by api.meetinggenius.com/api/edit-user
             */
        ];

        // Remove empty values
        $payload = array_filter($payload, function($value) {
            return $value !== '';
        });

        return $this->put('api/edit-user', $payload);
    }

    /**
     * Get user status from Meeting Genius
     * 
     * Endpoint: /api/user-status
     * 
     * @param string $user_id The Meeting Genius user ID (AppID)
     * 
     * @return array Response from the API
     */
    public function get_user_status($user_id) {
        return $this->get('api/user-status', ['id' => $user_id]);
    }
}

/**
 * Get the Meeting Genius API instance (singleton pattern)
 */
function asc_meeting_genius_api() {
    static $instance = null;
    if ($instance === null) {
        $instance = new Meeting_Genius_API();
    }
    return $instance;
}

/**
 * Store debug output in session for footer display
 */
function asc_meeting_genius_store_debug($debug_data) {
    if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
        session_start();
    }
    
    if (!isset($_SESSION['asc_meeting_genius_debug'])) {
        $_SESSION['asc_meeting_genius_debug'] = [];
    }
    
    $_SESSION['asc_meeting_genius_debug'] = array_merge($_SESSION['asc_meeting_genius_debug'], $debug_data);
}

/**
 * Get and clear debug output from session
 */
function asc_meeting_genius_get_debug() {
    if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
        session_start();
    }
    
    $debug = $_SESSION['asc_meeting_genius_debug'] ?? [];
    unset($_SESSION['asc_meeting_genius_debug']);
    
    return $debug;
}

/**
 * Render debug output in footer (only in simulation mode)
 */
function asc_meeting_genius_render_debug_footer() {
    $config = get_option('asc_meeting_genius_config', []);
    
    if (empty($config['simulation_mode'])) {
        return;
    }

    $debug_data = asc_meeting_genius_get_debug();
    
    if (empty($debug_data)) {
        return;
    }

    ?>
    <div id="asc-meeting-genius-debug" style="
        position: fixed;
        bottom: 0;
        left: 0;
        right: 0;
        background: #1e1e1e;
        color: #d4d4d4;
        font-family: 'Consolas', 'Monaco', monospace;
        font-size: 12px;
        max-height: 300px;
        overflow-y: auto;
        z-index: 99999;
        border-top: 3px solid #ff6b35;
        box-shadow: 0 -4px 20px rgba(0,0,0,0.3);
    ">
        <div style="padding: 10px 15px; background: #2d2d2d; display: flex; justify-content: space-between; align-items: center; position: sticky; top: 0;">
            <span style="color: #ff6b35; font-weight: bold;">🔧 Meeting Genius API Debug (Simulation Mode)</span>
            <button onclick="document.getElementById('asc-meeting-genius-debug').style.display='none'" 
                    style="background: #ff6b35; color: white; border: none; padding: 5px 10px; cursor: pointer; border-radius: 3px;">
                Close
            </button>
        </div>
        <div style="padding: 15px;">
            <?php foreach ($debug_data as $index => $entry): ?>
                <div style="margin-bottom: 20px; padding: 15px; background: #2d2d2d; border-radius: 5px; border-left: 3px solid #4ec9b0;">
                    <div style="margin-bottom: 10px;">
                        <span style="color: #4ec9b0;">[<?php echo esc_html($entry['timestamp']); ?>]</span>
                        <span style="color: #ce9178; font-weight: bold;"><?php echo esc_html($entry['method']); ?></span>
                        <span style="color: #9cdcfe;"><?php echo esc_html($entry['endpoint']); ?></span>
                        <?php if (!empty($entry['simulation'])): ?>
                            <span style="background: #ff6b35; color: white; padding: 2px 6px; border-radius: 3px; font-size: 10px; margin-left: 10px;">SIMULATED</span>
                        <?php endif; ?>
                    </div>
                    
                    <div style="margin-bottom: 10px;">
                        <div style="color: #569cd6; margin-bottom: 5px;">Request:</div>
                        <pre style="background: #1e1e1e; padding: 10px; border-radius: 3px; overflow-x: auto; margin: 0;"><?php echo esc_html(json_encode($entry['request'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)); ?></pre>
                    </div>
                    
                    <div>
                        <div style="color: #569cd6; margin-bottom: 5px;">Response:</div>
                        <pre style="background: #1e1e1e; padding: 10px; border-radius: 3px; overflow-x: auto; margin: 0;"><?php echo esc_html(json_encode($entry['response'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)); ?></pre>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php
}
add_action('wp_footer', 'asc_meeting_genius_render_debug_footer', 9999);
add_action('admin_footer', 'asc_meeting_genius_render_debug_footer', 9999);
