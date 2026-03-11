<form action="<?php echo esc_url(admin_url('admin-post.php')); ?>" method="POST" class="asc-login-form">
    <input type="hidden" name="action" value="asc_login">
    <?php wp_nonce_field('asc_login_action', 'asc_login_nonce'); ?>

    <div>
        <label for="email">Email Address</label>
        <input type="email" name="email" id="email" required>
    </div>

    <div>
        <label for="password">Password</label>
        <input type="password" name="password" id="password" required>
    </div>

    <div>
        <button type="submit">Login</button>
    </div>
</form>
