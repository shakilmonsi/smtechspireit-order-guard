<?php
/**
 * SMOG_Logger — ভবিষ্যৎ log extension-এর জন্য wrapper।
 *
 * @package SMTechSpireit_Order_Guard
 */

defined( 'ABSPATH' ) || exit;

class SMOG_Logger {

    /**
     * WooCommerce logger-এ debug message লেখে।
     *
     * @param string $message
     * @param string $level  debug|info|notice|warning|error
     */
    public static function log( $message, $level = 'info' ) {
        if ( function_exists( 'wc_get_logger' ) ) {
            $logger = wc_get_logger();
            $logger->log( $level, $message, array( 'source' => 'smog-order-guard' ) );
        }
    }
}
