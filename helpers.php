<?php
/**
 * Helper utilities.
 * debug() only outputs when WP_DEBUG is enabled so it never
 * breaks a live site.
 */

function debug($arr) {
    if (!defined('WP_DEBUG') || !WP_DEBUG) return;
    echo '<pre>';
    var_dump($arr);
    echo '</pre>';
}
