<?php
if (!defined('ABSPATH')) exit;

global $wp;
$current_url = home_url(add_query_arg([], $wp->request));
$base_url = home_url('/');
?>

<div class="asc-dashboard-wrapper">
    <aside class="asc-dashboard-sidebar">
        <ul>
            <li><a href="<?php echo esc_url(asc_get_plugin_page('licenses')); ?>">Manage Licenses</a></li>
            <li><a href="<?php echo esc_url(asc_get_plugin_page('download')); ?>">Download Plugin</a></li>
            <li><a href="<?php echo esc_url(asc_get_plugin_page('profile')); ?>">Update Profile</a></li>
            <li><a href="<?php echo esc_url(wp_logout_url(home_url())); ?>">Logout</a></li>
        </ul>
    </aside>

    <main class="asc-dashboard-content">
        <?php echo $content; ?>
    </main>
</div>
