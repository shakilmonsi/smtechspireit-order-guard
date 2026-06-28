<?php
/**
 * SMOG_Blocker — WooCommerce checkout ও order placement hook করে।
 *
 * @package SMTechSpireit_Order_Guard
 */

defined( 'ABSPATH' ) || exit;

class SMOG_Blocker {

    public static function init() {
        // Checkout page-এ notice দেখানো
        add_action( 'woocommerce_before_checkout_form',   array( __CLASS__, 'show_checkout_notice' ), 5 );

        // Order place করার আগে ব্লক চেক
        add_action( 'woocommerce_checkout_process',       array( __CLASS__, 'block_order_if_needed' ) );

        // সফল অর্ডারের পর লগ করা
        add_action( 'woocommerce_checkout_order_created', array( __CLASS__, 'log_successful_order' ) );

        // REST API (block-এ-based checkout) সাপোর্ট
        add_action( 'woocommerce_store_api_checkout_order_processed', array( __CLASS__, 'log_successful_order' ) );
    }

    // ------------------------------------------------------------------
    // Checkout page-এ সতর্কবার্তা দেখানো
    // ------------------------------------------------------------------
    public static function show_checkout_notice() {
        if ( 'yes' !== get_option( 'smog_enabled', 'yes' ) ) {
            return;
        }

        $ip = SMOG_Helper::get_client_ip();

        // Whitelist হলে কিছু দেখাবে না
        if ( SMOG_Helper::is_whitelisted( $ip ) ) {
            return;
        }

        // Blacklist হলে সরাসরি ব্লক করো
        if ( SMOG_Helper::is_blacklisted( $ip ) ) {
            wc_add_notice(
                '<strong>🚫 আপনার IP ব্লক করা হয়েছে।</strong> অনুগ্রহ করে আমাদের সাথে যোগাযোগ করুন।',
                'error'
            );
            return;
        }

        $last_time = SMOG_DB::get_last_order_time( $ip );
        if ( ! $last_time ) {
            return;
        }

        $hours    = absint( get_option( 'smog_block_hours', 24 ) );
        $elapsed  = current_time( 'timestamp' ) - strtotime( $last_time );

        if ( $elapsed < ( $hours * HOUR_IN_SECONDS ) ) {
            wc_add_notice( SMOG_Helper::get_block_message( $last_time ), 'notice' );
        }
    }

    // ------------------------------------------------------------------
    // Order place করার সময় ব্লক
    // ------------------------------------------------------------------
    public static function block_order_if_needed() {
        if ( 'yes' !== get_option( 'smog_enabled', 'yes' ) ) {
            return;
        }

        $ip = SMOG_Helper::get_client_ip();

        // Whitelist → pass
        if ( SMOG_Helper::is_whitelisted( $ip ) ) {
            return;
        }

        // Blacklist → block
        if ( SMOG_Helper::is_blacklisted( $ip ) ) {
            SMOG_DB::log_blocked( $ip );
            SMOG_Helper::send_admin_email( $ip );
            wc_add_notice(
                '<strong>🚫 আপনার IP ব্লক করা হয়েছে।</strong> অনুগ্রহ করে আমাদের সাথে যোগাযোগ করুন।',
                'error'
            );
            throw new Exception( 'IP blocked.' );
        }

        $last_time = SMOG_DB::get_last_order_time( $ip );
        if ( ! $last_time ) {
            return;
        }

        $hours   = absint( get_option( 'smog_block_hours', 24 ) );
        $elapsed = current_time( 'timestamp' ) - strtotime( $last_time );

        if ( $elapsed < ( $hours * HOUR_IN_SECONDS ) ) {
            SMOG_DB::log_blocked( $ip );
            SMOG_Helper::send_admin_email( $ip );
            wc_add_notice( SMOG_Helper::get_block_message( $last_time ), 'error' );
            // WooCommerce checkout process বন্ধ করতে wc_add_notice 'error' যথেষ্ট
        }
    }

    // ------------------------------------------------------------------
    // সফল অর্ডারের পর লগ
    // ------------------------------------------------------------------
    public static function log_successful_order( $order ) {
        $ip = SMOG_Helper::get_client_ip();

        // WC_Order object অথবা order ID — দুটোই সাপোর্ট
        $order_id = is_object( $order ) ? $order->get_id() : absint( $order );

        SMOG_DB::log_order( $ip, $order_id );
    }
}
