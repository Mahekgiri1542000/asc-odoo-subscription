<?php
$current_user = wp_get_current_user();
ob_start();
?>

<h2>Update Profile</h2>

<?php if (isset($_GET['updated'])): ?>
    <p class="success-message">Profile updated successfully.</p>
<?php endif; ?>

<form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
    <input type="hidden" name="action" value="asc_update_profile">
    <?php wp_nonce_field('asc_update_profile_action', 'asc_update_profile_nonce'); ?>

    <div>
        <label for="first_name">First Name</label>
        <input type="text" name="first_name" value="<?php echo esc_attr($current_user->first_name); ?>" required>
    </div>

    <div>
        <label for="last_name">Last Name</label>
        <input type="text" name="last_name" value="<?php echo esc_attr($current_user->last_name); ?>" required>
    </div>

    <div>
        <button type="submit" name="asc_update_profile_submit" value="1">Save Changes</button>
    </div>
</form>

<h2>Reset Password</h2>

<?php if (isset($_GET['password_updated'])): ?>
    <p class="success-message">Password changed successfully.</p>
<?php elseif (isset($_GET['password_error'])): ?>
    <p class="error-message">Passwords do not match or are too weak.</p>
<?php endif; ?>

<form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
    <input type="hidden" name="action" value="asc_reset_password">
    <?php wp_nonce_field('asc_reset_password_action', 'asc_reset_password_nonce'); ?>

    <div>
        <label for="new_password">New Password</label>
        <input type="password" name="new_password" required>
    </div>

    <div>
        <label for="confirm_password">Confirm Password</label>
        <input type="password" name="confirm_password" required>
    </div>

    <div>
        <button type="submit" name="asc_reset_password_submit" value="1">Change Password</button>
    </div>
</form>


<?php
$content = ob_get_clean();
include plugin_dir_path(__FILE__) . '/dashboard-layout.php';
