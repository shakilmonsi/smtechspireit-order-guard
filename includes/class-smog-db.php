<?php
/**
 * SMOG_DB — Database table create/drop এবং ডেটা পরিষ্কার।
 *
 * @package SMTechSpireit_Order_Guard
 */

defined( 'ABSPATH' ) || exit;

class SMOG_DB {

    /**
     * Plugin activation-এ custom table তৈরি করে।
     */
    public static function install() {
        global $wpdb;

        $table      = $wpdb->prefix . SMOG_TABLE;
        $charset    = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE IF NOT EXISTS {$table} (
            id          BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            ip_address  VARCHAR(45)         NOT NULL,
            order_id    BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
            blocked     TINYINT(1)          NOT NULL DEFAULT 0,
            created_at  DATETIME            NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            KEY idx_ip   (ip_address),
            KEY idx_time (created_at)
        ) {$charset};";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta( $sql );

        add_option( 'smog_version', SMOG_VERSION );
    }

    /**
     * Deactivation-এ মেয়াদোত্তীর্ণ লগ মুছে ফেলে।
     */
    public static function cleanup_old_logs() {
        global $wpdb;
        $table = $wpdb->prefix . SMOG_TABLE;
        $hours = absint( get_option( 'smog_block_hours', 24 ) );
        $wpdb->query(
            $wpdb->prepare(
                "DELETE FROM {$table} WHERE created_at < DATE_SUB(NOW(), INTERVAL %d HOUR)",
                $hours
            )
        );
    }

    /**
     * নির্দিষ্ট IP-এর সর্বশেষ অর্ডার সময় খোঁজে।
     *
     * @param string $ip
     * @return string|null  DateTime string অথবা null
     */
    public static function get_last_order_time( $ip ) {
        global $wpdb;
        $table = $wpdb->prefix . SMOG_TABLE;

        return $wpdb->get_var(
            $wpdb->prepare(
                "SELECT created_at FROM {$table}
                 WHERE ip_address = %s AND blocked = 0
                 ORDER BY created_at DESC
                 LIMIT 1",
                $ip
            )
        );
    }

    /**
     * সফল অর্ডার লগ করে।
     *
     * @param string $ip
     * @param int    $order_id
     */
    public static function log_order( $ip, $order_id = 0 ) {
        global $wpdb;
        $wpdb->insert(
            $wpdb->prefix . SMOG_TABLE,
            array(
                'ip_address' => sanitize_text_field( $ip ),
                'order_id'   => absint( $order_id ),
                'blocked'    => 0,
                'created_at' => current_time( 'mysql' ),
            ),
            array( '%s', '%d', '%d', '%s' )
        );
    }

    /**
     * ব্লক হওয়া attempt লগ করে।
     *
     * @param string $ip
     */
    public static function log_blocked( $ip ) {
        global $wpdb;
        $wpdb->insert(
            $wpdb->prefix . SMOG_TABLE,
            array(
                'ip_address' => sanitize_text_field( $ip ),
                'order_id'   => 0,
                'blocked'    => 1,
                'created_at' => current_time( 'mysql' ),
            ),
            array( '%s', '%d', '%d', '%s' )
        );
    }

    /**
     * Admin log table-এর জন্য সব লগ আনে (paginated)।
     *
     * @param int $per_page
     * @param int $paged
     * @return array
     */
    public static function get_logs( $per_page = 30, $paged = 1 ) {
        global $wpdb;
        $table  = $wpdb->prefix . SMOG_TABLE;
        $offset = ( $paged - 1 ) * $per_page;

        return $wpdb->get_results(
            $wpdb->prepare(
                "SELECT * FROM {$table} ORDER BY created_at DESC LIMIT %d OFFSET %d",
                $per_page,
                $offset
            )
        );
    }

    /**
     * মোট লগ সংখ্যা।
     *
     * @return int
     */
    public static function count_logs() {
        global $wpdb;
        return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}" . SMOG_TABLE );
    }

    /**
     * সব লগ মুছে ফেলে।
     */
    public static function clear_all_logs() {
        global $wpdb;
        $wpdb->query( "TRUNCATE TABLE {$wpdb->prefix}" . SMOG_TABLE );
    }
}
