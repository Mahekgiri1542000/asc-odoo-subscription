<?php ob_start(); ?>

<h2>Your Licenses</h2>

<?php if ( empty( $licenses ) ) : ?>
    <p>You don't have any licenses yet.</p>
<?php else : ?>
    <table>
        <thead>
            <tr>
                <th>License Key</th>
                <th>Created Date</th>
                <th>Expiration Date</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ( $licenses as $license ) : ?>
                <tr>
                    <td style="text-align: center;"><?php echo esc_html( $license['license_key'] ); ?></td>
                    <td style="text-align: center;">
                        <?php 
                        echo !empty( $license['date_created'] ) 
                            ? esc_html( date( 'F j, Y', strtotime( $license['date_created'] ) ) ) 
                            : '—'; 
                        ?>
                    </td>
                    <td style="text-align: center;">
                        <?php 
                        echo !empty( $license['date_expiry'] ) 
                            ? esc_html( date( 'F j, Y', strtotime( $license['date_expiry'] ) ) ) 
                            : '—'; 
                        ?>
                    </td>
                    <td style="text-align: center;">
                        <?php
                        $status = strtolower( $license['lic_status'] ); // normalize to lowercase
                        $status_label = ucfirst( $status ); // make first letter capital
                        ?>
                        <span class="status <?php echo esc_attr( $status ); ?>">
                            <?php echo esc_html( $status_label ); ?>
                        </span>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>


<form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="asc-purchase-key">
    <input type="hidden" name="action" value="asc_purchase_key">
    <?php wp_nonce_field('asc_purchase_action', 'asc_purchase_nonce'); ?>
    <button type="submit" name="asc_purchase_key_submitted" value="1">Purchase New Key</button>
</form>

<?php
$content = ob_get_clean();
include plugin_dir_path(__FILE__) . '/dashboard-layout.php';
?>
