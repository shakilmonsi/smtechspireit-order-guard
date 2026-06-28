<?php
/**
 * SMOG_Admin — WordPress Admin সেটিংস পেইজ ও লগ ভিউয়ার।
 *
 * @package SMTechSpireit_Order_Guard
 */

defined( 'ABSPATH' ) || exit;

class SMOG_Admin {

    public static function init() {
        add_action( 'admin_menu',            array( __CLASS__, 'register_menu' ) );
        add_action( 'admin_init',            array( __CLASS__, 'register_settings' ) );
        add_action( 'admin_post_smog_clear_logs', array( __CLASS__, 'handle_clear_logs' ) );
        add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_styles' ) );
    }

    // ------------------------------------------------------------------
    // Menu
    // ------------------------------------------------------------------
    public static function register_menu() {
        add_submenu_page(
            'woocommerce',
            'Order Guard — SMTechSpireit',
            '🛡️ Order Guard',
            'manage_woocommerce',
            'smog-settings',
            array( __CLASS__, 'render_settings_page' )
        );
    }

    // ------------------------------------------------------------------
    // Settings Registration
    // ------------------------------------------------------------------
    public static function register_settings() {
        // General
        register_setting( 'smog_options', 'smog_enabled',       array( 'sanitize_callback' => 'sanitize_text_field', 'default' => 'yes' ) );
        register_setting( 'smog_options', 'smog_block_hours',   array( 'sanitize_callback' => 'absint',              'default' => 24 ) );
        register_setting( 'smog_options', 'smog_max_orders',    array( 'sanitize_callback' => 'absint',              'default' => 1 ) );
        register_setting( 'smog_options', 'smog_contact_info',  array( 'sanitize_callback' => 'sanitize_text_field', 'default' => '' ) );

        // Whitelist / Blacklist
        register_setting( 'smog_options', 'smog_ip_whitelist',  array( 'sanitize_callback' => 'sanitize_textarea_field', 'default' => '' ) );
        register_setting( 'smog_options', 'smog_ip_blacklist',  array( 'sanitize_callback' => 'sanitize_textarea_field', 'default' => '' ) );

        // Email
        register_setting( 'smog_options', 'smog_email_notify',  array( 'sanitize_callback' => 'sanitize_text_field', 'default' => 'no' ) );
        register_setting( 'smog_options', 'smog_email_address', array( 'sanitize_callback' => 'sanitize_email',       'default' => get_option( 'admin_email' ) ) );
    }

    // ------------------------------------------------------------------
    // Enqueue minimal CSS
    // ------------------------------------------------------------------
    public static function enqueue_styles( $hook ) {
        if ( strpos( $hook, 'smog-settings' ) === false ) {
            return;
        }
        // Hind Siliguri font
        wp_enqueue_style(
            'smog-google-font',
            'https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;600;700&display=swap',
            array(),
            SMOG_VERSION
        );
    }

    // ------------------------------------------------------------------
    // Clear Logs Handler
    // ------------------------------------------------------------------
    public static function handle_clear_logs() {
        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            wp_die( 'Permission denied.' );
        }
        check_admin_referer( 'smog_clear_logs' );
        SMOG_DB::clear_all_logs();
        wp_safe_redirect( admin_url( 'admin.php?page=smog-settings&tab=logs&cleared=1' ) );
        exit;
    }

    // ------------------------------------------------------------------
    // Settings Page Render
    // ------------------------------------------------------------------
    public static function render_settings_page() {
        $active_tab = isset( $_GET['tab'] ) ? sanitize_text_field( wp_unslash( $_GET['tab'] ) ) : 'general';
        ?>
        <div class="wrap" style="font-family:'Hind Siliguri',sans-serif;">

            <!-- Header -->
            <div style="background:linear-gradient(135deg,#1a3c5e,#2d7dd2);border-radius:10px;padding:20px 28px;margin-bottom:24px;color:#fff;display:flex;align-items:center;gap:14px;">
                <span style="font-size:36px;">🛡️</span>
                <div>
                    <h1 style="margin:0;font-size:24px;font-weight:700;color:#fff;">SMTechSpireit Order Guard</h1>
                    <p style="margin:4px 0 0;opacity:.85;font-size:14px;">আপনার WooCommerce স্টোরকে অপব্যবহার থেকে রক্ষা করুন — v<?php echo esc_html( SMOG_VERSION ); ?></p>
                </div>
                <div style="margin-left:auto;text-align:right;">
                    <?php
                    $status = get_option( 'smog_enabled', 'yes' );
                    $badge  = 'yes' === $status
                        ? '<span style="background:#28a745;color:#fff;padding:4px 12px;border-radius:20px;font-size:13px;font-weight:600;">✅ সক্রিয়</span>'
                        : '<span style="background:#dc3545;color:#fff;padding:4px 12px;border-radius:20px;font-size:13px;font-weight:600;">❌ নিষ্ক্রিয়</span>';
                    echo wp_kses_post( $badge );
                    ?>
                </div>
            </div>

            <!-- Stats Cards -->
            <?php
            $total_logs    = SMOG_DB::count_logs();
            $blocked_count = self::count_blocked();
            $allowed_count = $total_logs - $blocked_count;
            ?>
            <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:16px;margin-bottom:24px;">
                <?php
                self::stat_card( '📦', 'মোট লগ', $total_logs, '#1a3c5e' );
                self::stat_card( '✅', 'সফল অর্ডার', $allowed_count, '#28a745' );
                self::stat_card( '🚫', 'ব্লক হয়েছে', $blocked_count, '#dc3545' );
                ?>
            </div>

            <!-- Tabs -->
            <nav class="nav-tab-wrapper" style="margin-bottom:0;">
                <?php
                $tabs = array(
                    'general'   => '⚙️ সাধারণ সেটিংস',
                    'access'    => '🔒 Whitelist / Blacklist',
                    'email'     => '📧 Email নোটিফিকেশন',
                    'logs'      => '📋 লগ রিপোর্ট',
                );
                foreach ( $tabs as $slug => $label ) {
                    $active = $active_tab === $slug ? ' nav-tab-active' : '';
                    echo '<a href="' . esc_url( admin_url( 'admin.php?page=smog-settings&tab=' . $slug ) ) . '" class="nav-tab' . esc_attr( $active ) . '">' . esc_html( $label ) . '</a>';
                }
                ?>
            </nav>

            <div style="background:#fff;border:1px solid #ccd0d4;border-top:none;border-radius:0 0 8px 8px;padding:28px;">

                <?php if ( isset( $_GET['settings-updated'] ) ) : ?>
                    <div class="notice notice-success is-dismissible"><p>✅ সেটিংস সংরক্ষণ হয়েছে।</p></div>
                <?php endif; ?>

                <?php if ( 'general' === $active_tab ) : ?>
                    <!-- GENERAL TAB -->
                    <form method="post" action="options.php">
                        <?php settings_fields( 'smog_options' ); ?>
                        <table class="form-table" style="font-family:'Hind Siliguri',sans-serif;">
                            <tr>
                                <th>প্লাগইন চালু/বন্ধ</th>
                                <td>
                                    <label>
                                        <input type="checkbox" name="smog_enabled" value="yes" <?php checked( get_option( 'smog_enabled', 'yes' ), 'yes' ); ?>>
                                        Order Guard সক্রিয় রাখুন
                                    </label>
                                </td>
                            </tr>
                            <tr>
                                <th>ব্লক সময়সীমা (ঘণ্টা)</th>
                                <td>
                                    <input type="number" name="smog_block_hours" value="<?php echo esc_attr( get_option( 'smog_block_hours', 24 ) ); ?>" min="1" max="720" style="width:100px;">
                                    <p class="description">এই সংখ্যক ঘণ্টার মধ্যে একই IP থেকে পুনরায় অর্ডার ব্লক হবে। (ডিফল্ট: ২৪ ঘণ্টা)</p>
                                </td>
                            </tr>
                            <tr>
                                <th>সর্বোচ্চ অর্ডার সংখ্যা</th>
                                <td>
                                    <input type="number" name="smog_max_orders" value="<?php echo esc_attr( get_option( 'smog_max_orders', 1 ) ); ?>" min="1" max="100" style="width:100px;">
                                    <p class="description">উল্লিখিত সময়ের মধ্যে একটি IP কতটি অর্ডার করতে পারবে।</p>
                                </td>
                            </tr>
                            <tr>
                                <th>যোগাযোগ নম্বর / লিংক</th>
                                <td>
                                    <input type="text" name="smog_contact_info" value="<?php echo esc_attr( get_option( 'smog_contact_info', '' ) ); ?>" style="width:350px;" placeholder="যেমন: 01XXXXXXXXX অথবা Facebook Page লিংক">
                                    <p class="description">ব্লক বার্তায় এই তথ্য দেখাবে।</p>
                                </td>
                            </tr>
                        </table>
                        <?php submit_button( '💾 সেটিংস সংরক্ষণ করুন' ); ?>
                    </form>

                    <!-- Preview of block message -->
                    <div style="margin-top:24px;">
                        <h3>📢 গ্রাহক যা দেখবেন (Preview)</h3>
                        <?php
                        $fake_time = gmdate( 'Y-m-d H:i:s', current_time( 'timestamp' ) - 2 * HOUR_IN_SECONDS );
                        echo wp_kses_post( SMOG_Helper::get_block_message( $fake_time ) );
                        ?>
                    </div>

                <?php elseif ( 'access' === $active_tab ) : ?>
                    <!-- WHITELIST / BLACKLIST TAB -->
                    <form method="post" action="options.php">
                        <?php settings_fields( 'smog_options' ); ?>
                        <table class="form-table" style="font-family:'Hind Siliguri',sans-serif;">
                            <tr>
                                <th style="vertical-align:top;padding-top:12px;">✅ IP Whitelist</th>
                                <td>
                                    <textarea name="smog_ip_whitelist" rows="8" style="width:400px;font-family:monospace;"><?php echo esc_textarea( get_option( 'smog_ip_whitelist', '' ) ); ?></textarea>
                                    <p class="description">এই IP গুলো কখনো ব্লক হবে না। প্রতি লাইনে একটি IP লিখুন।</p>
                                </td>
                            </tr>
                            <tr>
                                <th style="vertical-align:top;padding-top:12px;">🚫 IP Blacklist</th>
                                <td>
                                    <textarea name="smog_ip_blacklist" rows="8" style="width:400px;font-family:monospace;"><?php echo esc_textarea( get_option( 'smog_ip_blacklist', '' ) ); ?></textarea>
                                    <p class="description">এই IP গুলো সবসময় ব্লক থাকবে। প্রতি লাইনে একটি IP লিখুন।</p>
                                </td>
                            </tr>
                        </table>
                        <?php submit_button( '💾 সংরক্ষণ করুন' ); ?>
                    </form>

                <?php elseif ( 'email' === $active_tab ) : ?>
                    <!-- EMAIL TAB -->
                    <form method="post" action="options.php">
                        <?php settings_fields( 'smog_options' ); ?>
                        <table class="form-table" style="font-family:'Hind Siliguri',sans-serif;">
                            <tr>
                                <th>Email নোটিফিকেশন</th>
                                <td>
                                    <label>
                                        <input type="checkbox" name="smog_email_notify" value="yes" <?php checked( get_option( 'smog_email_notify', 'no' ), 'yes' ); ?>>
                                        অর্ডার ব্লক হলে Admin-কে email পাঠাও
                                    </label>
                                </td>
                            </tr>
                            <tr>
                                <th>Email ঠিকানা</th>
                                <td>
                                    <input type="email" name="smog_email_address" value="<?php echo esc_attr( get_option( 'smog_email_address', get_option( 'admin_email' ) ) ); ?>" style="width:300px;">
                                    <p class="description">ব্লক notification এই email-এ যাবে।</p>
                                </td>
                            </tr>
                        </table>
                        <?php submit_button( '💾 সংরক্ষণ করুন' ); ?>
                    </form>

                <?php elseif ( 'logs' === $active_tab ) : ?>
                    <!-- LOGS TAB -->
                    <?php if ( isset( $_GET['cleared'] ) ) : ?>
                        <div class="notice notice-success is-dismissible"><p>✅ সব লগ মুছে ফেলা হয়েছে।</p></div>
                    <?php endif; ?>

                    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;">
                        <h2 style="margin:0;">📋 IP লগ রিপোর্ট</h2>
                        <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" onsubmit="return confirm('সব লগ মুছে ফেলবেন?');">
                            <input type="hidden" name="action" value="smog_clear_logs">
                            <?php wp_nonce_field( 'smog_clear_logs' ); ?>
                            <button type="submit" class="button button-secondary" style="color:#dc3545;border-color:#dc3545;">🗑️ সব লগ মুছুন</button>
                        </form>
                    </div>

                    <?php
                    $paged    = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1;
                    $per_page = 30;
                    $logs     = SMOG_DB::get_logs( $per_page, $paged );
                    $total    = SMOG_DB::count_logs();
                    $pages    = ceil( $total / $per_page );
                    ?>

                    <table class="widefat striped" style="font-family:'Hind Siliguri',sans-serif;font-size:13px;">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>IP Address</th>
                                <th>Order ID</th>
                                <th>স্ট্যাটাস</th>
                                <th>সময়</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ( empty( $logs ) ) : ?>
                                <tr><td colspan="5" style="text-align:center;padding:20px;color:#888;">কোনো লগ নেই।</td></tr>
                            <?php else : ?>
                                <?php foreach ( $logs as $i => $log ) : ?>
                                    <tr>
                                        <td><?php echo esc_html( ( ( $paged - 1 ) * $per_page ) + $i + 1 ); ?></td>
                                        <td><code><?php echo esc_html( $log->ip_address ); ?></code></td>
                                        <td>
                                            <?php if ( $log->order_id ) : ?>
                                                <a href="<?php echo esc_url( admin_url( 'post.php?post=' . $log->order_id . '&action=edit' ) ); ?>">#<?php echo esc_html( $log->order_id ); ?></a>
                                            <?php else : ?>
                                                —
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ( $log->blocked ) : ?>
                                                <span style="background:#dc3545;color:#fff;padding:2px 8px;border-radius:12px;font-size:12px;">🚫 ব্লক</span>
                                            <?php else : ?>
                                                <span style="background:#28a745;color:#fff;padding:2px 8px;border-radius:12px;font-size:12px;">✅ সফল</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo esc_html( SMOG_Helper::format_time( $log->created_at ) ); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>

                    <!-- Pagination -->
                    <?php if ( $pages > 1 ) : ?>
                        <div style="margin-top:16px;">
                            <?php
                            echo wp_kses_post( paginate_links( array(
                                'base'    => add_query_arg( 'paged', '%#%' ),
                                'format'  => '',
                                'current' => $paged,
                                'total'   => $pages,
                            ) ) );
                            ?>
                        </div>
                    <?php endif; ?>

                <?php endif; ?>

            </div><!-- .wrap inner -->

            <p style="color:#aaa;font-size:12px;margin-top:12px;text-align:right;">SMTechSpireit Order Guard v<?php echo esc_html( SMOG_VERSION ); ?> | Developed by <a href="https://smtechspireit.com" target="_blank">SMTechSpireit</a></p>
        </div>
        <?php
    }

    // ------------------------------------------------------------------
    // Stat card helper
    // ------------------------------------------------------------------
    private static function stat_card( $icon, $label, $value, $color ) {
        echo '<div style="background:#fff;border:1px solid #ddd;border-top:4px solid ' . esc_attr( $color ) . ';border-radius:8px;padding:18px 22px;text-align:center;">
            <div style="font-size:28px;">' . esc_html( $icon ) . '</div>
            <div style="font-size:30px;font-weight:700;color:' . esc_attr( $color ) . ';line-height:1;">' . esc_html( $value ) . '</div>
            <div style="color:#555;font-size:13px;margin-top:4px;">' . esc_html( $label ) . '</div>
        </div>';
    }

    // ------------------------------------------------------------------
    // Blocked log count
    // ------------------------------------------------------------------
    private static function count_blocked() {
        global $wpdb;
        return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}" . SMOG_TABLE . " WHERE blocked = 1" );
    }
}
