<?php
/**
 * Plugin Name: SMTechSpireit Order Guard
 * Plugin URI:  https://smtechspireit.com
 * Description: একই IP থেকে নির্দিষ্ট সময়ের মধ্যে একাধিক অর্ডার ব্লক করে। Competitor abuse থেকে আপনার WooCommerce স্টোর রক্ষা করুন।
 * Version:     1.0.0
 * Author:      SMTechSpireit
 * Author URI:  https://smtechspireit.com
 * Text Domain: smtechspireit-order-guard
 * Domain Path: /languages
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * WC requires at least: 6.0
 * WC tested up to:      8.5
 * License: GPL v2 or later
 */

defined( 'ABSPATH' ) || exit;

define( 'SMOG_VERSION', '1.0.0' );
define( 'SMOG_FILE',    __FILE__ );
define( 'SMOG_PATH',    plugin_dir_path( __FILE__ ) );
define( 'SMOG_URL',     plugin_dir_url( __FILE__ ) );
define( 'SMOG_TABLE',   'smog_ip_log' );

require_once SMOG_PATH . 'includes/class-smog-db.php';
require_once SMOG_PATH . 'includes/class-smog-helper.php';
require_once SMOG_PATH . 'includes/class-smog-blocker.php';
require_once SMOG_PATH . 'includes/class-smog-logger.php';
require_once SMOG_PATH . 'admin/class-smog-admin.php';

register_activation_hook(   __FILE__, array( 'SMOG_DB', 'install' ) );
register_deactivation_hook( __FILE__, array( 'SMOG_DB', 'cleanup_old_logs' ) );

add_action( 'plugins_loaded', 'smog_boot', 20 );

function smog_boot() {
    if ( ! class_exists( 'WooCommerce' ) ) {
        add_action( 'admin_notices', function () {
            echo '<div class="notice notice-error"><p>
                <strong>SMTechSpireit Order Guard:</strong> WooCommerce সক্রিয় নেই। প্লাগইনটি কাজ করবে না।
            </p></div>';
        } );
        return;
    }
    SMOG_Blocker::init();
    SMOG_Admin::init();
}
