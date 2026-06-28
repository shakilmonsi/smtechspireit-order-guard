<?php
/**
 * SMOG_Helper — Utility functions।
 *
 * @package SMTechSpireit_Order_Guard
 */

defined( 'ABSPATH' ) || exit;

class SMOG_Helper {

    /**
     * Visitor-এর real IP address বের করে।
     * Proxy / Cloudflare সহ সব situation handle করে।
     *
     * @return string
     */
    public static function get_client_ip() {
        $headers = array(
            'HTTP_CF_CONNECTING_IP',   // Cloudflare
            'HTTP_X_FORWARDED_FOR',
            'HTTP_X_REAL_IP',
            'HTTP_CLIENT_IP',
            'REMOTE_ADDR',
        );

        foreach ( $headers as $header ) {
            if ( ! empty( $_SERVER[ $header ] ) ) {
                $ip = trim( explode( ',', sanitize_text_field( wp_unslash( $_SERVER[ $header ] ) ) )[0] );
                if ( filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE ) ) {
                    return $ip;
                }
            }
        }

        // fallback — private/local IP হলেও ফেরত দাও
        return isset( $_SERVER['REMOTE_ADDR'] )
            ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) )
            : '0.0.0.0';
    }

    /**
     * IP টি whitelist-এ আছে কিনা চেক করে।
     *
     * @param string $ip
     * @return bool
     */
    public static function is_whitelisted( $ip ) {
        $list = get_option( 'smog_ip_whitelist', '' );
        if ( empty( trim( $list ) ) ) {
            return false;
        }
        $ips = array_map( 'trim', explode( "\n", $list ) );
        return in_array( $ip, $ips, true );
    }

    /**
     * IP টি blacklist-এ আছে কিনা চেক করে।
     *
     * @param string $ip
     * @return bool
     */
    public static function is_blacklisted( $ip ) {
        $list = get_option( 'smog_ip_blacklist', '' );
        if ( empty( trim( $list ) ) ) {
            return false;
        }
        $ips = array_map( 'trim', explode( "\n", $list ) );
        return in_array( $ip, $ips, true );
    }

    /**
     * Block message তৈরি করে — সময় সহ বাংলায়।
     *
     * @param string $last_order_time  MySQL datetime
     * @return string  HTML message
     */
    public static function get_block_message( $last_order_time ) {
        $hours      = absint( get_option( 'smog_block_hours', 24 ) );
        $max_orders = absint( get_option( 'smog_max_orders', 1 ) );
        $contact    = esc_html( get_option( 'smog_contact_info', '' ) );

        // কতক্ষণ পরে আবার order করা যাবে
        $next_allowed = strtotime( $last_order_time ) + ( $hours * HOUR_IN_SECONDS );
        $remaining    = $next_allowed - current_time( 'timestamp' );
        $remaining_h  = max( 0, ceil( $remaining / HOUR_IN_SECONDS ) );

        $msg  = '<div class="smog-alert-box" style="
                    background:#fff3cd;
                    border:2px solid #e6a817;
                    border-radius:8px;
                    padding:16px 20px;
                    margin:16px 0;
                    font-family:\'Hind Siliguri\',\'Noto Sans Bengali\',sans-serif;
                    font-size:15px;
                    line-height:1.7;
                    color:#5c3d00;
                ">';
        $msg .= '<strong style="font-size:17px;display:block;margin-bottom:6px;">⚠️ সর্বোচ্চ অর্ডার সীমা পূর্ণ হয়েছে</strong>';
        $msg .= "আপনি সর্বোচ্চ অর্ডার সীমা পূর্ণ করেছেন। আমাদের পলিসি অনুযায়ী, নির্দিষ্ট এই {$hours} ঘণ্টার মধ্যে {$max_orders} টি অর্ডার করতে পারবেন।";
        $msg .= '<br>অনুগ্রহ করে নির্দিষ্ট সময় পরে আবার চেষ্টা করুন';

        if ( ! empty( $contact ) ) {
            $msg .= " অথবা আমাদের সাথে যোগাযোগ করুনঃ <strong>{$contact}</strong>";
        }

        if ( $remaining_h > 0 ) {
            $msg .= "<br><small>⏳ আনুমানিক {$remaining_h} ঘণ্টা পরে আবার অর্ডার করতে পারবেন।</small>";
        }

        $msg .= '</div>';

        return $msg;
    }

    /**
     * Admin notification email পাঠায়।
     *
     * @param string $ip
     */
    public static function send_admin_email( $ip ) {
        if ( 'yes' !== get_option( 'smog_email_notify', 'no' ) ) {
            return;
        }

        $to      = get_option( 'smog_email_address', get_option( 'admin_email' ) );
        $subject = '⚠️ [Order Guard] সন্দেহজনক অর্ডার ব্লক হয়েছে — ' . get_bloginfo( 'name' );
        $body    = "SMTechSpireit Order Guard একটি অর্ডার ব্লক করেছে।\n\n"
                 . "IP Address : {$ip}\n"
                 . 'সময়       : ' . current_time( 'mysql' ) . "\n"
                 . 'সাইট      : ' . home_url() . "\n\n"
                 . "এই IP থেকে নির্দিষ্ট সময়ের মধ্যে আগে একটি অর্ডার করা হয়েছে।\n"
                 . "প্রয়োজনে এই IP ব্লকলিস্টে যোগ করুন।";

        wp_mail( $to, $subject, $body );
    }

    /**
     * সময় format করে বাংলায়।
     *
     * @param string $datetime
     * @return string
     */
    public static function format_time( $datetime ) {
        if ( empty( $datetime ) ) {
            return '—';
        }
        return date_i18n( 'd M Y, h:i A', strtotime( $datetime ) );
    }
}
