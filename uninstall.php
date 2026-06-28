<?php
/**
 * Uninstall — Plugin মুছে ফেলার সময় DB table ও options পরিষ্কার করে।
 *
 * @package SMTechSpireit_Order_Guard
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

global $wpdb;

// Custom table মুছো
$table = $wpdb->prefix . 'smog_ip_log';
$wpdb->query( "DROP TABLE IF EXISTS {$table}" ); // phpcs:ignore

// Options মুছো
$options = array(
    'smog_enabled',
    'smog_block_hours',
    'smog_max_orders',
    'smog_contact_info',
    'smog_ip_whitelist',
    'smog_ip_blacklist',
    'smog_email_notify',
    'smog_email_address',
    'smog_version',
);

foreach ( $options as $option ) {
    delete_option( $option );
}
