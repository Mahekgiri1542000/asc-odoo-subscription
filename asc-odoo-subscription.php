<?php
/**
 * Plugin Name: ASC Odoo Subscription
 * Description: Syncs Odoo subscriptions with WordPress memberships.
 * Version: 1.0
 * Author: ASC Creative
 */

if (!defined('ABSPATH')) exit; // Exit if accessed directly

require_once('odoo.php');
require_once('lib.php');
require_once('config.php');
include_once('helpers.php');

// Libraries
require_once('lib/rest.php');
require_once('lib/tiers.php');          // Tier definitions & helpers — must load before plugin-settings
require_once('lib/pricing.php');        // Dynamic pricing (defines asc_clear_price_cache) — must load before plugin-settings
require_once('lib/plugin-settings.php');
require_once('lib/config-validation.php');
require_once('lib/odoo-subscription-sync.php');
require_once('lib/purchase.php');
require_once('lib/manage-license.php');
require_once('lib/update-profile.php');
require_once('lib/login-form.php');

// Meeting Genius Integration (Optional Feature)
require_once('lib/meeting-genius-api.php');
require_once('lib/meeting-genius-user-fields.php');
require_once('lib/meeting-genius-rest.php');

// Debug (comment out in production)
// require_once('lib/debug.php');