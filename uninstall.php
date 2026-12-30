<?php
/**
 * プラグインを削除したときの片付け。
 *
 * 投票数・設定・データファイルは、入れ直したときに続きから使えるように残す。
 * 消すのは、プラグインが無いと意味を持たないもの（予約・一時データ・専用サイトマップ）だけ。
 *
 * @package Kashiwazaki_SEO_Poll
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
    exit;
}

require_once __DIR__ . '/includes/util.php';

/**
 * 1 つのサイトの片付け。
 */
function kashiwazaki_poll_uninstall_site() {
    global $wpdb;

    wp_unschedule_hook( 'kashiwazaki_poll_regen_event' );
    wp_unschedule_hook( 'kashiwazaki_poll_regenerate_poll' );

    foreach ( array( '_transient_poll_shortcode_usage_', '_transient_timeout_poll_shortcode_usage_', '_transient_kspoll_form_', '_transient_timeout_kspoll_form_' ) as $prefix ) {
        $wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s", $wpdb->esc_like( $prefix ) . '%' ) );
    }
    delete_transient( 'kashiwazaki_poll_regen_lock' );

    // サイトマップに載っているページはプラグインが無いと開けないので消す（入れ直すと、下の印が無いことで作り直される）。
    $sitemap = kashiwazaki_poll_sitemap_file_path();
    if ( file_exists( $sitemap ) ) {
        wp_delete_file( $sitemap );
    }
    kashiwazaki_poll_delete_misplaced_sitemap();

    foreach ( array( 'kashiwazaki_poll_datasets_regenerated_v106', 'kashiwazaki_poll_datasets_regen_attempts_v106', 'kashiwazaki_poll_datasets_regen_last_v106', 'kashiwazaki_poll_flush_rewrite_rules', 'kashiwazaki_poll_rewrite_version' ) as $option ) {
        delete_option( $option );
    }
}

if ( is_multisite() ) {
    foreach ( get_sites( array( 'fields' => 'ids', 'number' => 0 ) ) as $kashiwazaki_poll_site_id ) {
        switch_to_blog( $kashiwazaki_poll_site_id );
        kashiwazaki_poll_uninstall_site();
        restore_current_blog();
    }
} else {
    kashiwazaki_poll_uninstall_site();
}
