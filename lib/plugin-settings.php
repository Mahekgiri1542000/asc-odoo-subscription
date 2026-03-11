<?php
if (!defined('ABSPATH')) exit;

function asc_register_plugin_settings_page() {
    add_options_page(
        'ASC Plugin Settings',
        'ASC Plugin Settings',
        'manage_options',
        'asc-plugin-settings',
        'asc_render_plugin_settings_page'
    );
}
add_action('admin_menu', 'asc_register_plugin_settings_page');

function asc_register_plugin_settings() {
    register_setting('asc_plugin_settings_group', 'asc_plugin_pages');
    register_setting('asc_plugin_settings_group', 'asc_plugin_config');
    register_setting('asc_plugin_settings_group', 'asc_odoo_config');
    register_setting('asc_plugin_settings_group', 'asc_meeting_genius_config');
    register_setting('asc_plugin_settings_group', 'asc_tier_config');
}
add_action('admin_init', 'asc_register_plugin_settings');

function asc_render_plugin_settings_page() {
    $pages = get_pages();
    $options = get_option('asc_plugin_pages', []);
    $config = get_option('asc_plugin_config', []);
    $odoo_config = get_option('asc_odoo_config', []);
    $mg_config = get_option('asc_meeting_genius_config', []);
    
    // Get current tab
    $active_tab = isset($_GET['tab']) ? $_GET['tab'] : 'pages';
    ?>
    <div class="wrap">
        <h1>ASC Plugin Settings</h1>
        
        <h2 class="nav-tab-wrapper">
            <a href="?page=asc-plugin-settings&tab=pages" class="nav-tab <?php echo $active_tab == 'pages' ? 'nav-tab-active' : ''; ?>">Page Settings</a>
            <a href="?page=asc-plugin-settings&tab=license" class="nav-tab <?php echo $active_tab == 'license' ? 'nav-tab-active' : ''; ?>">License Config</a>
            <a href="?page=asc-plugin-settings&tab=odoo" class="nav-tab <?php echo $active_tab == 'odoo' ? 'nav-tab-active' : ''; ?>">Odoo Config</a>
            <a href="?page=asc-plugin-settings&tab=tiers" class="nav-tab <?php echo $active_tab == 'tiers' ? 'nav-tab-active' : ''; ?>">Tiers &amp; Pricing</a>
            <a href="?page=asc-plugin-settings&tab=meeting-genius" class="nav-tab <?php echo $active_tab == 'meeting-genius' ? 'nav-tab-active' : ''; ?>">Meeting Genius</a>
            <a href="?page=asc-plugin-settings&tab=current" class="nav-tab <?php echo $active_tab == 'current' ? 'nav-tab-active' : ''; ?>">Current Settings</a>
        </h2>
        
        <form method="post" action="options.php">
            <?php settings_fields('asc_plugin_settings_group'); ?>
            
            <?php if ($active_tab == 'pages'): ?>
                <h2>Page Configuration</h2>
                <table class="form-table">
                    <tr>
                        <th scope="row">Login Page</th>
                        <td>
                            <?php wp_dropdown_pages([
                                'name' => 'asc_plugin_pages[login]',
                                'selected' => $options['login'] ?? '',
                                'show_option_none' => 'Select a Page',
                                'post_status' => array( 'publish', 'private')
                            ]); ?>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">Manage Licenses Page</th>
                        <td>
                            <?php wp_dropdown_pages([
                                'name' => 'asc_plugin_pages[licenses]',
                                'selected' => $options['licenses'] ?? '',
                                'show_option_none' => 'Select a Page',
                                'post_status' => array( 'publish', 'private')
                            ]); ?>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">Success Page</th>
                        <td>
                            <?php wp_dropdown_pages([
                                'name' => 'asc_plugin_pages[success]',
                                'selected' => $options['success'] ?? '',
                                'show_option_none' => 'Select a Page',
                                'post_status' => array( 'publish', 'private')
                            ]); ?>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">Cancellation Page</th>
                        <td>
                            <?php wp_dropdown_pages([
                                'name' => 'asc_plugin_pages[cancellation]',
                                'selected' => $options['cancellation'] ?? '',
                                'show_option_none' => 'Select a Page',
                                'post_status' => array( 'publish', 'private')
                            ]); ?>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">Update Profile Page</th>
                        <td>
                            <?php wp_dropdown_pages([
                                'name' => 'asc_plugin_pages[profile]',
                                'selected' => $options['profile'] ?? '',
                                'show_option_none' => 'Select a Page',
                                'post_status' => array( 'publish', 'private')
                            ]); ?>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">Download Page</th>
                        <td>
                            <?php wp_dropdown_pages([
                                'name' => 'asc_plugin_pages[download]',
                                'selected' => $options['download'] ?? '',
                                'show_option_none' => 'Select a Page',
                                'post_status' => array( 'publish', 'private')
                            ]); ?>
                        </td>
                    </tr>
                </table>
            
            <?php elseif ($active_tab == 'license'): ?>
                <h2>License & API Configuration</h2>
                <p class="description">Leave fields empty to use default values from config.php</p>
                <table class="form-table">
                    <tr>
                        <th scope="row">License Creation Key</th>
                        <td>
                            <input type="text" name="asc_plugin_config[license_creation_key]" value="<?php echo esc_attr($config['license_creation_key'] ?? ''); ?>" class="regular-text" />
                            <p class="description">Default: <?php echo esc_html(ASC_ODOO_QMPP_LICENSE_CREATION_KEY); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">Special Secret Key</th>
                        <td>
                            <input type="text" name="asc_plugin_config[special_secret_key]" value="<?php echo esc_attr($config['special_secret_key'] ?? ''); ?>" class="regular-text" />
                            <p class="description">Default: <?php echo esc_html(ASC_ODOO_QMPP_SPECIAL_SECRET_KEY); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">License Server URL</th>
                        <td>
                            <input type="url" name="asc_plugin_config[license_server_url]" value="<?php echo esc_attr($config['license_server_url'] ?? ''); ?>" class="regular-text" />
                            <p class="description">Default: <?php echo esc_html(ASC_ODOO_QMPP_LICENSE_SERVER_URL); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">Item Reference</th>
                        <td>
                            <input type="text" name="asc_plugin_config[item_reference]" value="<?php echo esc_attr($config['item_reference'] ?? ''); ?>" class="regular-text" />
                            <p class="description">Default: <?php echo esc_html(ASC_ODOO_QMPP_ITEM_REFERENCE); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">API Domain</th>
                        <td>
                            <input type="url" name="asc_plugin_config[api_domain]" value="<?php echo esc_attr($config['api_domain'] ?? ''); ?>" class="regular-text" />
                            <p class="description">Default: <?php echo esc_html(ASC_ODDO_API_DOMAIN); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">API Key</th>
                        <td>
                            <textarea name="asc_plugin_config[api_key]" rows="3" class="large-text"><?php echo esc_textarea($config['api_key'] ?? ''); ?></textarea>
                            <p class="description">JWT Bearer Token for API authentication</p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">Product Name</th>
                        <td>
                            <input type="text" name="asc_plugin_config[product_name]" value="<?php echo esc_attr($config['product_name'] ?? ''); ?>" class="regular-text" />
                            <p class="description">Default: <?php echo esc_html(ASC_PRODUCT_NAME); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">Product Code</th>
                        <td>
                            <input type="text" name="asc_plugin_config[product_code]" value="<?php echo esc_attr($config['product_code'] ?? ''); ?>" class="regular-text" />
                            <p class="description">Default: <?php echo esc_html(ASC_PRODUCT_CODE); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">Product ID</th>
                        <td>
                            <input type="number" name="asc_plugin_config[product_id]" value="<?php echo esc_attr($config['product_id'] ?? ''); ?>" class="small-text" />
                            <p class="description">Default: <?php echo esc_html(ASC_PRODUCT_ID); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">Recurrence Code ID</th>
                        <td>
                            <input type="number" name="asc_plugin_config[recurrence_code_id]" value="<?php echo esc_attr($config['recurrence_code_id'] ?? ''); ?>" class="small-text" />
                            <p class="description">Default: <?php echo esc_html(ASC_RECURRENCE_CODE_ID); ?></p>
                        </td>
                    </tr>
                </table>
            
            <?php elseif ($active_tab == 'odoo'): ?>
                <h2>Odoo Connection Configuration</h2>
                <p class="description">Leave fields empty to use default values from OdooSubscriptionSync class</p>
                <table class="form-table">
                    <tr>
                        <th scope="row">Odoo URL</th>
                        <td>
                            <input type="url" name="asc_odoo_config[odoo_url]" value="<?php echo esc_attr($odoo_config['odoo_url'] ?? ''); ?>" class="regular-text" />
                            <p class="description">Default: https://erp.asccreative.com</p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">Odoo Database</th>
                        <td>
                            <input type="text" name="asc_odoo_config[odoo_db]" value="<?php echo esc_attr($odoo_config['odoo_db'] ?? ''); ?>" class="regular-text" />
                            <p class="description">Default: asccreative</p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">Odoo Username</th>
                        <td>
                            <input type="email" name="asc_odoo_config[odoo_username]" value="<?php echo esc_attr($odoo_config['odoo_username'] ?? ''); ?>" class="regular-text" />
                            <p class="description">Default: ryan@asccreative.com</p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">Odoo API Key</th>
                        <td>
                            <input type="text" name="asc_odoo_config[odoo_api_key]" value="<?php echo esc_attr($odoo_config['odoo_api_key'] ?? ''); ?>" class="regular-text" />
                            <p class="description">Odoo API authentication key</p>
                        </td>
                    </tr>
                </table>
            
            <?php elseif ($active_tab == 'tiers'): ?>
                <h2>Tiers &amp; Pricing Configuration</h2>
                <p class="description">Override the default prices and Odoo product IDs for each subscription tier. Leave fields blank to use the default values defined in <code>lib/tiers.php</code>. After saving, click "Clear Price Cache" to force the website to fetch fresh prices.</p>
                <?php $tier_config = get_option('asc_tier_config', []); $tiers_def = asc_get_tiers(); ?>
                <table class="form-table">
                <?php foreach ($tiers_def as $tk => $tier): ?>
                    <tr><th colspan="2" style="background:#f0f0f1;font-size:15px;padding:10px 15px;">
                        <?php echo esc_html($tier['name']); ?> — <small><?php echo esc_html($tier['buildings_label']); ?></small>
                    </th></tr>
                    <tr>
                        <th>Monthly Price ($)</th>
                        <td><input type="number" step="0.01" name="asc_tier_config[<?php echo $tk; ?>_monthly]" value="<?php echo esc_attr($tier_config[$tk.'_monthly'] ?? ''); ?>" class="small-text" placeholder="<?php echo esc_attr($tier['price_monthly']); ?>"> <p class="description">Default: $<?php echo $tier['price_monthly']; ?></p></td>
                    </tr>
                    <tr>
                        <th>Annual Price ($)</th>
                        <td><input type="number" step="0.01" name="asc_tier_config[<?php echo $tk; ?>_annual]" value="<?php echo esc_attr($tier_config[$tk.'_annual'] ?? ''); ?>" class="small-text" placeholder="<?php echo esc_attr($tier['price_annual']); ?>"> <p class="description">Default: $<?php echo $tier['price_annual']; ?></p></td>
                    </tr>
                    <tr>
                        <th>Odoo Product ID</th>
                        <td><input type="number" name="asc_tier_config[<?php echo $tk; ?>_product_id]" value="<?php echo esc_attr($tier_config[$tk.'_product_id'] ?? ''); ?>" class="small-text" placeholder="<?php echo esc_attr($tier['product_id']); ?>"> <p class="description">Default: <?php echo esc_html($tier['product_id']); ?></p></td>
                    </tr>
                    <tr>
                        <th>Odoo Product Code</th>
                        <td><input type="text" name="asc_tier_config[<?php echo $tk; ?>_product_code]" value="<?php echo esc_attr($tier_config[$tk.'_product_code'] ?? ''); ?>" class="regular-text" placeholder="<?php echo esc_attr($tier['product_code']); ?>"> <p class="description">Default: <?php echo esc_html($tier['product_code']); ?></p></td>
                    </tr>
                    <tr>
                        <th>Monthly Recurrence ID (Odoo)</th>
                        <td><input type="number" name="asc_tier_config[<?php echo $tk; ?>_rec_monthly]" value="<?php echo esc_attr($tier_config[$tk.'_rec_monthly'] ?? ''); ?>" class="small-text" placeholder="<?php echo esc_attr($tier['recurrence_monthly_id']); ?>"></td>
                    </tr>
                    <tr>
                        <th>Annual Recurrence ID (Odoo)</th>
                        <td><input type="number" name="asc_tier_config[<?php echo $tk; ?>_rec_annual]" value="<?php echo esc_attr($tier_config[$tk.'_rec_annual'] ?? ''); ?>" class="small-text" placeholder="<?php echo esc_attr($tier['recurrence_annual_id']); ?>"></td>
                    </tr>
                <?php endforeach; ?>
                </table>
                <p style="margin-top:20px;">
                    <a href="<?php echo add_query_arg(['asc_clear_price_cache' => '1', '_wpnonce' => wp_create_nonce('asc_clear_cache')]); ?>" class="button button-secondary">&#x1F5D1; Clear Price Cache</a>
                    <span class="description" style="margin-left:10px;">Forces the website to fetch fresh prices from Odoo on next page load.</span>
                </p>
                <?php
                // Handle cache clear
                if (isset($_GET['asc_clear_price_cache']) && wp_verify_nonce($_GET['_wpnonce'], 'asc_clear_cache')) {
                    asc_clear_price_cache();
                    echo '<div class="notice notice-success inline"><p>Price cache cleared successfully.</p></div>';
                }
                ?>

            <?php elseif ($active_tab == 'meeting-genius'): ?>
                <h2>Meeting Genius Integration</h2>
                <p class="description">Configure the Meeting Genius API integration. This feature is optional and can be disabled.</p>
                
                <table class="form-table">
                    <tr>
                        <th scope="row">Enable Meeting Genius</th>
                        <td>
                            <label>
                                <input type="checkbox" name="asc_meeting_genius_config[enabled]" value="1" <?php checked(!empty($mg_config['enabled'])); ?> />
                                Enable Meeting Genius integration
                            </label>
                            <p class="description">When disabled, all Meeting Genius features will be hidden.</p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">API URL</th>
                        <td>
                            <input type="url" name="asc_meeting_genius_config[api_url]" value="<?php echo esc_attr($mg_config['api_url'] ?? ''); ?>" class="regular-text" placeholder="https://api.meetinggenius.com" />
                            <p class="description">Default: https://api.meetinggenius.com</p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">API Key</th>
                        <td>
                            <input type="text" name="asc_meeting_genius_config[api_key]" value="<?php echo esc_attr($mg_config['api_key'] ?? ''); ?>" class="regular-text" />
                            <p class="description">Your Meeting Genius API key for authentication.</p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">Callback Secret</th>
                        <td>
                            <input type="text" name="asc_meeting_genius_config[callback_secret]" value="<?php echo esc_attr($mg_config['callback_secret'] ?? ''); ?>" class="regular-text" />
                            <p class="description">Secret key for validating incoming callbacks from Meeting Genius. Leave empty to accept all callbacks (not recommended for production).</p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">Simulation Mode</th>
                        <td>
                            <label>
                                <input type="checkbox" name="asc_meeting_genius_config[simulation_mode]" value="1" <?php checked(!empty($mg_config['simulation_mode'])); ?> />
                                Enable Simulation Mode
                            </label>
                            <p class="description">When enabled, API calls will return simulated responses and debug output will be shown in the page footer.</p>
                        </td>
                    </tr>
                </table>

                <hr style="margin: 30px 0;" />
                
                <h3>API Endpoints Reference</h3>
                <p class="description">These are the endpoints used by this plugin:</p>
                <table class="wp-list-table widefat fixed striped" style="max-width: 800px;">
                    <thead>
                        <tr>
                            <th>Endpoint</th>
                            <th>Method</th>
                            <th>Description</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td><code>/api/register-user</code></td>
                            <td>POST</td>
                            <td>Register a new user with Meeting Genius</td>
                        </tr>
                        <tr>
                            <td><code>/api/edit-user</code></td>
                            <td>PUT</td>
                            <td>Update an existing user's information</td>
                        </tr>
                        <tr>
                            <td><code>/api/user-status</code></td>
                            <td>GET</td>
                            <td>Get a user's current status</td>
                        </tr>
                    </tbody>
                </table>

                <hr style="margin: 30px 0;" />
                
                <h3>Callback Endpoint</h3>
                <p class="description">Meeting Genius can send callbacks to this URL:</p>
                <p><code><?php echo esc_html(rest_url('asc/v1/app-callback')); ?></code></p>
                <p class="description">Expected payload: <code>{"id": "user_app_id", "name": "User Name", ...}</code></p>

                <?php if (!empty($mg_config['simulation_mode'])): ?>
                <hr style="margin: 30px 0;" />
                <h3>Recent Callback Logs (Simulation Mode)</h3>
                <?php asc_meeting_genius_render_callback_logs(); ?>
                <?php endif; ?>
            
            <?php elseif ($active_tab == 'current'): ?>
                <h2>Current Configuration Settings</h2>
                <p class="description">View all active configuration values (custom overrides and defaults)</p>
                
                <style>
                    .config-section { margin-top: 30px; }
                    .config-section h3 { 
                        background: #f0f0f1; 
                        padding: 10px 15px; 
                        margin: 0 0 15px 0;
                        border-left: 4px solid #2271b1;
                    }
                    .config-table { width: 100%; border-collapse: collapse; }
                    .config-table th, .config-table td { 
                        padding: 12px; 
                        text-align: left; 
                        border-bottom: 1px solid #ddd; 
                        word-wrap: break-word;
                        overflow-wrap: break-word;
                    }
                    .config-table th { 
                        background: #f9f9f9; 
                        font-weight: 600;
                        width: 35%;
                    }
                    .config-table td { 
                        font-family: monospace; 
                        max-width: 600px;
                    }
                    .config-value-override { color: #d63638; font-weight: 600; }
                    .config-value-default { color: #2271b1; }
                    .config-badge { 
                        display: inline-block; 
                        padding: 2px 8px; 
                        font-size: 11px; 
                        border-radius: 3px; 
                        margin-left: 8px;
                        font-family: sans-serif;
                    }
                    .badge-override { background: #d63638; color: white; }
                    .badge-default { background: #2271b1; color: white; }
                    .obfuscated { 
                        background: #f0f0f0; 
                        padding: 2px 6px; 
                        border-radius: 3px;
                        font-style: italic;
                    }
                </style>
                
                <div class="config-section">
                    <h3>📄 Page Configuration</h3>
                    <table class="config-table">
                        <thead>
                            <tr>
                                <th>Setting</th>
                                <th>Value</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $page_keys = ['login' => 'Login Page', 'licenses' => 'Manage Licenses', 'success' => 'Success Page', 
                                          'cancellation' => 'Cancellation Page', 'profile' => 'Update Profile', 'download' => 'Download Page'];
                            foreach ($page_keys as $key => $label):
                                $page_id = $options[$key] ?? null;
                                $page_title = $page_id ? get_the_title($page_id) : 'Not Set';
                                $page_url = $page_id ? get_permalink($page_id) : '#';
                            ?>
                            <tr>
                                <th><?php echo esc_html($label); ?></th>
                                <td>
                                    <?php if ($page_id): ?>
                                        <?php echo esc_html($page_title); ?> 
                                        <a href="<?php echo esc_url($page_url); ?>" target="_blank" style="text-decoration: none;">🔗</a>
                                    <?php else: ?>
                                        <span style="color: #999;">Not configured</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <div class="config-section">
                    <h3>🔐 License & API Configuration</h3>
                    <table class="config-table">
                        <thead>
                            <tr>
                                <th>Setting</th>
                                <th>Current Value</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $license_configs = [
                                'license_creation_key' => ['label' => 'License Creation Key', 'value' => asc_get_license_creation_key(), 'obfuscate' => true],
                                'special_secret_key' => ['label' => 'Special Secret Key', 'value' => asc_get_special_secret_key(), 'obfuscate' => true],
                                'license_server_url' => ['label' => 'License Server URL', 'value' => asc_get_license_server_url()],
                                'item_reference' => ['label' => 'Item Reference', 'value' => asc_get_item_reference()],
                                'api_domain' => ['label' => 'API Domain', 'value' => asc_get_api_domain()],
                                'api_key' => ['label' => 'API Key', 'value' => asc_get_api_key(), 'obfuscate' => true],
                                'product_name' => ['label' => 'Product Name', 'value' => asc_get_product_name()],
                                'product_code' => ['label' => 'Product Code', 'value' => asc_get_product_code()],
                                'product_id' => ['label' => 'Product ID', 'value' => asc_get_product_id()],
                                'recurrence_code_id' => ['label' => 'Recurrence Code ID', 'value' => asc_get_recurrence_code_id()],
                            ];
                            
                            foreach ($license_configs as $key => $data):
                                $is_override = !empty($config[$key]);
                                $display_value = $data['value'];
                                if (!empty($data['obfuscate']) && !empty($display_value)) {
                                    $display_value = substr($display_value, 0, 8) . str_repeat('*', max(0, strlen($display_value) - 12)) . substr($display_value, -4);
                                }
                            ?>
                            <tr>
                                <th>
                                    <?php echo esc_html($data['label']); ?>
                                    <?php if ($is_override): ?>
                                        <span class="config-badge badge-override">OVERRIDE</span>
                                    <?php else: ?>
                                        <span class="config-badge badge-default">DEFAULT</span>
                                    <?php endif; ?>
                                </th>
                                <td class="<?php echo $is_override ? 'config-value-override' : 'config-value-default'; ?>">
                                    <?php if (!empty($data['obfuscate'])): ?>
                                        <span class="obfuscated"><?php echo esc_html($display_value); ?></span>
                                    <?php else: ?>
                                        <?php echo esc_html($display_value); ?>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <div class="config-section">
                    <h3>🔗 Odoo Connection Configuration</h3>
                    <table class="config-table">
                        <thead>
                            <tr>
                                <th>Setting</th>
                                <th>Current Value</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $odoo_configs = [
                                'odoo_url' => ['label' => 'Odoo URL', 'value' => asc_get_odoo_url()],
                                'odoo_db' => ['label' => 'Odoo Database', 'value' => asc_get_odoo_db()],
                                'odoo_username' => ['label' => 'Odoo Username', 'value' => asc_get_odoo_username()],
                                'odoo_api_key' => ['label' => 'Odoo API Key', 'value' => asc_get_odoo_api_key(), 'obfuscate' => true],
                            ];
                            
                            foreach ($odoo_configs as $key => $data):
                                $is_override = !empty($odoo_config[$key]);
                                $display_value = $data['value'];
                                if (!empty($data['obfuscate']) && !empty($display_value)) {
                                    $display_value = substr($display_value, 0, 8) . str_repeat('*', max(0, strlen($display_value) - 12)) . substr($display_value, -4);
                                }
                            ?>
                            <tr>
                                <th>
                                    <?php echo esc_html($data['label']); ?>
                                    <?php if ($is_override): ?>
                                        <span class="config-badge badge-override">OVERRIDE</span>
                                    <?php else: ?>
                                        <span class="config-badge badge-default">DEFAULT</span>
                                    <?php endif; ?>
                                </th>
                                <td class="<?php echo $is_override ? 'config-value-override' : 'config-value-default'; ?>">
                                    <?php if (!empty($data['obfuscate'])): ?>
                                        <span class="obfuscated"><?php echo esc_html($display_value); ?></span>
                                    <?php else: ?>
                                        <?php echo esc_html($display_value); ?>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div class="config-section">
                    <h3>🎯 Meeting Genius Configuration</h3>
                    <table class="config-table">
                        <thead>
                            <tr>
                                <th>Setting</th>
                                <th>Current Value</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $mg_configs = [
                                'enabled' => ['label' => 'Feature Enabled', 'value' => !empty($mg_config['enabled']) ? 'Yes' : 'No'],
                                'api_url' => ['label' => 'API URL', 'value' => asc_get_meeting_genius_api_url()],
                                'api_key' => ['label' => 'API Key', 'value' => asc_get_meeting_genius_api_key(), 'obfuscate' => true],
                                'simulation_mode' => ['label' => 'Simulation Mode', 'value' => !empty($mg_config['simulation_mode']) ? 'Enabled' : 'Disabled'],
                                'callback_url' => ['label' => 'Callback URL', 'value' => rest_url('asc/v1/app-callback')],
                            ];
                            
                            foreach ($mg_configs as $key => $data):
                                $is_override = !empty($mg_config[$key]);
                                $display_value = $data['value'];
                                if (!empty($data['obfuscate']) && !empty($display_value)) {
                                    $display_value = substr($display_value, 0, 8) . str_repeat('*', max(0, strlen($display_value) - 12)) . substr($display_value, -4);
                                }
                            ?>
                            <tr>
                                <th>
                                    <?php echo esc_html($data['label']); ?>
                                    <?php if ($is_override && !in_array($key, ['callback_url'])): ?>
                                        <span class="config-badge badge-override">OVERRIDE</span>
                                    <?php elseif (!in_array($key, ['enabled', 'simulation_mode', 'callback_url'])): ?>
                                        <span class="config-badge badge-default">DEFAULT</span>
                                    <?php endif; ?>
                                </th>
                                <td class="<?php echo $is_override ? 'config-value-override' : 'config-value-default'; ?>">
                                    <?php if (!empty($data['obfuscate'])): ?>
                                        <span class="obfuscated"><?php echo esc_html($display_value); ?></span>
                                    <?php else: ?>
                                        <?php echo esc_html($display_value); ?>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            
            <?php endif; ?>
            
            <?php if ($active_tab != 'current'): ?>
                <?php submit_button(); ?>
            <?php endif; ?>
        </form>
    </div>
    <?php
}

function asc_get_plugin_page($key) {
    $pages = get_option('asc_plugin_pages', []);
    $page_id = $pages[$key] ?? null;
    return $page_id ? get_permalink($page_id) : '#';
}

// Helper functions to get config values with fallbacks
function asc_get_config($key, $default = '') {
    $config = get_option('asc_plugin_config', []);
    return !empty($config[$key]) ? $config[$key] : $default;
}

function asc_get_odoo_config($key, $default = '') {
    $config = get_option('asc_odoo_config', []);
    return !empty($config[$key]) ? $config[$key] : $default;
}

// Wrapper functions for easy access to config values
function asc_get_license_creation_key() {
    return asc_get_config('license_creation_key', ASC_ODOO_QMPP_LICENSE_CREATION_KEY);
}

function asc_get_special_secret_key() {
    return asc_get_config('special_secret_key', ASC_ODOO_QMPP_SPECIAL_SECRET_KEY);
}

function asc_get_license_server_url() {
    return asc_get_config('license_server_url', ASC_ODOO_QMPP_LICENSE_SERVER_URL);
}

function asc_get_item_reference() {
    return asc_get_config('item_reference', ASC_ODOO_QMPP_ITEM_REFERENCE);
}

function asc_get_api_domain() {
    return asc_get_config('api_domain', ASC_ODDO_API_DOMAIN);
}

function asc_get_api_key() {
    return asc_get_config('api_key', ASC_ODDO_API_KEY);
}

function asc_get_product_name() {
    return asc_get_config('product_name', ASC_PRODUCT_NAME);
}

function asc_get_product_code() {
    return asc_get_config('product_code', ASC_PRODUCT_CODE);
}

function asc_get_product_id() {
    return asc_get_config('product_id', ASC_PRODUCT_ID);
}

function asc_get_recurrence_code_id() {
    return asc_get_config('recurrence_code_id', ASC_RECURRENCE_CODE_ID);
}

function asc_get_odoo_url() {
    return asc_get_odoo_config('odoo_url', 'https://erp.asccreative.com');
}

function asc_get_odoo_db() {
    return asc_get_odoo_config('odoo_db', 'asccreative');
}

function asc_get_odoo_username() {
    return asc_get_odoo_config('odoo_username', 'ryan@asccreative.com');
}

function asc_get_odoo_api_key() {
    return asc_get_odoo_config('odoo_api_key', 'ac3f0c535063a11886eea7bcdf4409956b668fc5');
}

// Meeting Genius helper functions
function asc_get_meeting_genius_config($key, $default = '') {
    $config = get_option('asc_meeting_genius_config', []);
    return !empty($config[$key]) ? $config[$key] : $default;
}

function asc_get_meeting_genius_api_url() {
    return asc_get_meeting_genius_config('api_url', 'https://api.meetinggenius.com');
}

function asc_get_meeting_genius_api_key() {
    return asc_get_meeting_genius_config('api_key', '');
}

function asc_is_meeting_genius_enabled() {
    return !empty(asc_get_meeting_genius_config('enabled'));
}

function asc_is_meeting_genius_simulation_mode() {
    return !empty(asc_get_meeting_genius_config('simulation_mode'));
}
