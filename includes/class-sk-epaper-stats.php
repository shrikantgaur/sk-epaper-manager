<?php
/**
 * Visit dedupe table.
 *
 * Up to 2.1.x every counted view wrote a per-visitor transient (two rows) to
 * wp_options. On a busy news site that is tens of thousands of autoload-adjacent
 * rows a day, which bloats the options table every other plugin reads from.
 *
 * 2.2.0 keeps the same "one visitor, one view per edition per day" rule but
 * stores it in a small dedicated table:
 *
 *   {prefix}sk_epaper_stats ( post_id, visitor_hash, view_date, viewed_at )
 *
 * with a UNIQUE key on (post_id, visitor_hash, view_date), so the dedupe check
 * and the write are one atomic INSERT IGNORE. Rows older than the retention
 * window (2 days by default) are purged daily, so the table stays small.
 *
 * The running total is still the sk_epaper_views post meta it has always been;
 * this table never replaces it, so every existing count carries over untouched.
 * If the table cannot be created (no CREATE privilege, for example) counting
 * falls back to the old transient method instead of stopping.
 *
 * @package SK_ePaper_Manager
 * @since   2.2.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Stats table schema, dedupe and cleanup.
 */
class SK_EPaper_Stats {

    const TABLE        = 'sk_epaper_stats';
    const READY_OPTION = 'sk_epaper_stats_table_ready';
    const PURGE_HOOK   = 'sk_epaper_purge_stats';
    const LEGACY_HOOK  = 'sk_epaper_cleanup_legacy_transients';

    /**
     * Full table name.
     *
     * @return string
     */
    public static function table() {
        global $wpdb;

        return $wpdb->prefix . self::TABLE;
    }

    /**
     * Create or update the table. Safe to call repeatedly: dbDelta only adds
     * what is missing and never drops columns or data.
     *
     * @return bool Whether the table exists afterwards.
     */
    public static function install() {
        global $wpdb;

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';

        $table   = self::table();
        $charset = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE {$table} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  post_id bigint(20) unsigned NOT NULL DEFAULT 0,
  visitor_hash char(32) NOT NULL DEFAULT '',
  view_date date NOT NULL DEFAULT '1970-01-01',
  viewed_at datetime NOT NULL DEFAULT '1970-01-01 00:00:00',
  PRIMARY KEY  (id),
  UNIQUE KEY visit (post_id,visitor_hash,view_date),
  KEY view_date (view_date)
) {$charset};";

        dbDelta( $sql );

        $ready = self::table_exists();

        update_option( self::READY_OPTION, $ready ? 1 : 0, true );

        if ( $ready ) {
            self::schedule();
        }

        return $ready;
    }

    /**
     * Whether the table is really there.
     *
     * @return bool
     */
    public static function table_exists() {
        global $wpdb;

        $table = self::table();

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $found = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) );

        return $found === $table;
    }

    /**
     * Whether counting should use the table.
     *
     * @return bool
     */
    public static function is_ready() {
        return (bool) get_option( self::READY_OPTION, 0 );
    }

    /**
     * Record a visit. Returns true only for the first visit of the day.
     *
     * @param int    $post_id      ePaper post ID.
     * @param string $visitor_hash Salted visitor hash (never a raw IP).
     * @return bool|null True if new, false if a repeat, null if the table failed.
     */
    public static function claim_visit( $post_id, $visitor_hash ) {
        global $wpdb;

        $table = esc_sql( self::table() );

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $result = $wpdb->query(
            $wpdb->prepare(
                "INSERT IGNORE INTO {$table} (post_id, visitor_hash, view_date, viewed_at) VALUES (%d, %s, %s, %s)", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
                absint( $post_id ),
                $visitor_hash,
                current_time( 'Y-m-d' ),
                current_time( 'mysql' )
            )
        );

        if ( false === $result ) {
            return null;
        }

        return 1 === (int) $result;
    }

    /**
     * Days of rows to keep. Only today's rows are needed for dedupe; the
     * extra day covers visitors reading across midnight.
     *
     * @return int
     */
    public static function retention_days() {
        /**
         * Filter how many days of visit rows are kept.
         *
         * @since 2.2.0
         *
         * @param int $days Default 2.
         */
        return max( 1, (int) apply_filters( 'sk_epaper_stats_retention_days', 2 ) );
    }

    /**
     * Schedule the daily purge and the one-time legacy cleanup.
     *
     * @return void
     */
    public static function schedule() {
        if ( ! wp_next_scheduled( self::PURGE_HOOK ) ) {
            wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', self::PURGE_HOOK );
        }

        if ( ! get_option( 'sk_epaper_legacy_transients_cleaned' ) && ! wp_next_scheduled( self::LEGACY_HOOK ) ) {
            wp_schedule_single_event( time() + 60, self::LEGACY_HOOK );
        }
    }

    /**
     * Clear scheduled events (deactivation).
     *
     * @return void
     */
    public static function unschedule() {
        wp_clear_scheduled_hook( self::PURGE_HOOK );
        wp_clear_scheduled_hook( self::LEGACY_HOOK );
    }

    /**
     * Daily: drop rows outside the retention window. Totals live in post meta
     * and are not touched.
     *
     * @return void
     */
    public static function purge() {
        global $wpdb;

        if ( ! self::is_ready() ) {
            return;
        }

        $table  = esc_sql( self::table() );
        $cutoff = gmdate( 'Y-m-d', current_time( 'timestamp' ) - self::retention_days() * DAY_IN_SECONDS ); // phpcs:ignore WordPress.DateTime.CurrentTimeTimestamp.Requested

        // Own table, name from a constant; nothing to cache for a scheduled purge.
        $wpdb->query( $wpdb->prepare( "DELETE FROM {$table} WHERE view_date < %s LIMIT 50000", $cutoff ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
    }

    /**
     * One-time, batched: remove only the *expired* 2.1.x dedupe transients.
     *
     * Unexpired ones are left alone and simply run out within 24 hours (core
     * also clears expired transients daily). These rows only ever held a "1"
     * for dedupe; no view count lives in them.
     *
     * @return void
     */
    public static function cleanup_legacy_transients() {
        global $wpdb;

        $batch = 500;

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $timeouts = $wpdb->get_col(
            $wpdb->prepare(
                "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s AND option_value < %d LIMIT %d",
                $wpdb->esc_like( '_transient_timeout_sk_ep_v_' ) . '%',
                time(),
                $batch
            )
        );

        foreach ( (array) $timeouts as $timeout_name ) {
            $key = substr( $timeout_name, strlen( '_transient_timeout_' ) );
            delete_option( '_transient_' . $key );
            delete_option( $timeout_name );
        }

        if ( count( (array) $timeouts ) >= $batch ) {
            wp_schedule_single_event( time() + 60, self::LEGACY_HOOK );
            return;
        }

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $remaining = (int) $wpdb->get_var(
            $wpdb->prepare(
                "SELECT COUNT(*) FROM {$wpdb->options} WHERE option_name LIKE %s",
                $wpdb->esc_like( '_transient_timeout_sk_ep_v_' ) . '%'
            )
        );

        if ( $remaining > 0 ) {
            // Unexpired rows are still around; look again once they have run out.
            wp_schedule_single_event( time() + DAY_IN_SECONDS + HOUR_IN_SECONDS, self::LEGACY_HOOK );
            return;
        }

        update_option( 'sk_epaper_legacy_transients_cleaned', 1, false );
    }
}
