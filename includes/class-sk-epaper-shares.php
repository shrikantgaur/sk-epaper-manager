<?php
/**
 * Share counts: how often readers press a share button, by page and network.
 *
 * Totals only, in this site's own database:
 *
 *   {prefix}sk_epaper_shares ( post_id, page_id, network, total )
 *
 * page_id is the page's attachment, so totals follow a page when pages are
 * reordered; 0 stands for a whole edition shared from its card. Nothing about
 * the reader is kept here. To count one reader once a day, the visit table
 * holds the same short-lived salted hash it holds for views.
 *
 * What is counted is the button, not what happens afterwards: no network tells
 * a website whether the message was really sent.
 *
 * @package SK_ePaper_Manager
 * @since   2.4.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Records and reports share counts.
 */
class SK_EPaper_Shares {

    const TABLE        = 'sk_epaper_shares';
    const READY_OPTION = 'sk_epaper_shares_table_ready';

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
     * Create the table. Safe to call repeatedly.
     *
     * @return bool Whether the table exists afterwards.
     */
    public static function install() {
        global $wpdb;

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';

        $table   = self::table();
        $charset = $wpdb->get_charset_collate();

        dbDelta(
            "CREATE TABLE {$table} (
  post_id bigint(20) unsigned NOT NULL DEFAULT 0,
  page_id bigint(20) unsigned NOT NULL DEFAULT 0,
  network varchar(20) NOT NULL DEFAULT '',
  total bigint(20) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY  (post_id,page_id,network)
) {$charset};"
        );

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $ready = $table === $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) );

        update_option( self::READY_OPTION, $ready ? 1 : 0, true );

        return $ready;
    }

    /**
     * Whether the table is there to write to.
     *
     * @return bool
     */
    public static function is_ready() {
        return (bool) get_option( self::READY_OPTION, 0 );
    }

    /**
     * Whether shares are being counted.
     *
     * @return bool
     */
    public static function is_enabled() {
        /**
         * Filter whether share buttons are counted.
         *
         * @since 2.4.0
         *
         * @param bool $enabled Default true while share buttons are on.
         */
        return self::is_ready() && (bool) apply_filters( 'sk_epaper_count_shares', SK_EPaper_Share::is_enabled() );
    }

    /**
     * Address the reader script reports to, or '' when not counting.
     *
     * @return string
     */
    public static function get_endpoint() {
        return self::is_enabled() ? rest_url( SK_EPaper_Views::REST_NS . '/share/' ) : '';
    }

    /**
     * Register the REST route used by the share buttons.
     *
     * @return void
     */
    public static function register_rest_routes() {
        register_rest_route(
            SK_EPaper_Views::REST_NS,
            '/share/(?P<id>\d+)/(?P<page>\d+)/(?P<network>[a-z]+)',
            array(
                'methods'             => WP_REST_Server::CREATABLE,
                'callback'            => array( __CLASS__, 'handle_rest_share' ),
                // Public like the view counter: anybody may press Share.
                'permission_callback' => '__return_true',
                'args'                => array(
                    'id'      => array(
                        'required'          => true,
                        'sanitize_callback' => 'absint',
                    ),
                    'page'    => array(
                        'required'          => true,
                        'sanitize_callback' => 'absint',
                    ),
                    'network' => array(
                        'required' => true,
                        'type'     => 'string',
                        'enum'     => SK_EPaper_Share::get_network_keys(),
                    ),
                ),
            )
        );
    }

    /**
     * REST callback: count a share.
     *
     * @param WP_REST_Request $request Request.
     * @return WP_REST_Response
     */
    public static function handle_rest_share( $request ) {
        return rest_ensure_response(
            array(
                'counted' => self::record( absint( $request['id'] ), absint( $request['page'] ), (string) $request['network'] ),
            )
        );
    }

    /**
     * Count a share if it passes the same checks as a view.
     *
     * @param int    $post_id ePaper post ID.
     * @param int    $page    1-based page, or 0 for the whole edition.
     * @param string $network Network key.
     * @return bool Whether it was counted.
     */
    public static function record( $post_id, $page, $network ) {
        global $wpdb;

        if (
            ! self::is_enabled()
            || ! in_array( $network, SK_EPaper_Share::get_enabled_networks(), true )
            || 'epaper' !== get_post_type( $post_id )
            || 'publish' !== get_post_status( $post_id )
            || ! SK_EPaper_Views::should_count()
        ) {
            return false;
        }

        $page_id = 0;

        if ( $page > 0 ) {
            $pages = array_values( SK_EPaper_Renderer::get_images( $post_id ) );

            if ( empty( $pages[ $page - 1 ] ) ) {
                return false;
            }

            $page_id = absint( $pages[ $page - 1 ] );
        }

        if ( ! SK_EPaper_Views::claim( $post_id, 'share|' . $page_id . '|' . $network ) ) {
            return false;
        }

        $table = esc_sql( self::table() );

        // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- own table, name from a constant.
        $done = $wpdb->query(
            $wpdb->prepare(
                "INSERT INTO {$table} (post_id, page_id, network, total) VALUES (%d, %d, %s, 1) ON DUPLICATE KEY UPDATE total = total + 1",
                $post_id,
                $page_id,
                $network
            )
        );
        // phpcs:enable

        if ( ! $done ) {
            return false;
        }

        /**
         * Fires after a share has been counted.
         *
         * @since 2.4.0
         *
         * @param int    $post_id ePaper post ID.
         * @param int    $page    1-based page, or 0 for the whole edition.
         * @param string $network Network key.
         */
        do_action( 'sk_epaper_share_counted', $post_id, $page, $network );

        return true;
    }

    /**
     * Forget a deleted edition's totals.
     *
     * @param int $post_id Deleted post ID.
     * @return void
     */
    public static function delete_post( $post_id ) {
        global $wpdb;

        if ( self::is_ready() ) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
            $wpdb->delete( self::table(), array( 'post_id' => absint( $post_id ) ), array( '%d' ) );
        }
    }

    /* ---------------------------------------------------------------------
       Analytics screen
    --------------------------------------------------------------------- */

    /**
     * Totals by network over all published editions, most used first.
     *
     * @return array network => total.
     */
    public static function get_network_totals() {
        global $wpdb;

        if ( ! self::is_ready() ) {
            return array();
        }

        $table = esc_sql( self::table() );

        // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- own table, name from a constant.
        $rows = $wpdb->get_results(
            "SELECT s.network, SUM( s.total ) AS total FROM {$table} s
             INNER JOIN {$wpdb->posts} p ON p.ID = s.post_id AND p.post_status = 'publish'
             GROUP BY s.network ORDER BY total DESC"
        );
        // phpcs:enable

        return array_map( 'intval', wp_list_pluck( (array) $rows, 'total', 'network' ) );
    }

    /**
     * Most shared pages.
     *
     * @param int $limit How many.
     * @return array List of array( 'post_id', 'page_id', 'total', 'networks' => network => total ).
     */
    public static function get_top_pages( $limit = 10 ) {
        global $wpdb;

        if ( ! self::is_ready() ) {
            return array();
        }

        $table = esc_sql( self::table() );
        $top   = array();

        // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders, PluginCheck.Security.DirectDB.UnescapedDBParameter -- own table, name from a constant; placeholders are built to match the values.
        $rows = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT s.post_id, s.page_id, SUM( s.total ) AS total FROM {$table} s
                 INNER JOIN {$wpdb->posts} p ON p.ID = s.post_id AND p.post_status = 'publish'
                 GROUP BY s.post_id, s.page_id ORDER BY total DESC, s.post_id DESC, s.page_id ASC LIMIT %d",
                absint( $limit )
            )
        );

        foreach ( (array) $rows as $row ) {
            $top[ $row->post_id . '-' . $row->page_id ] = array(
                'post_id'  => (int) $row->post_id,
                'page_id'  => (int) $row->page_id,
                'total'    => (int) $row->total,
                'networks' => array(),
            );
        }

        if ( $top ) {
            $ids  = array_values( array_unique( wp_list_pluck( $top, 'post_id' ) ) );
            $rows = $wpdb->get_results(
                $wpdb->prepare(
                    "SELECT post_id, page_id, network, total FROM {$table} WHERE post_id IN (" . implode( ',', array_fill( 0, count( $ids ), '%d' ) ) . ') ORDER BY total DESC',
                    $ids
                )
            );

            foreach ( (array) $rows as $row ) {
                if ( isset( $top[ $row->post_id . '-' . $row->page_id ] ) ) {
                    $top[ $row->post_id . '-' . $row->page_id ]['networks'][ $row->network ] = (int) $row->total;
                }
            }
        }
        // phpcs:enable

        return array_values( $top );
    }

    /**
     * Network name for a table cell.
     *
     * @param string $network Network key.
     * @return string
     */
    protected static function get_label( $network ) {
        // The settings screen's label explains itself at length.
        if ( 'native' === $network ) {
            return __( 'Phone share menu', 'sk-epaper-manager' );
        }

        $labels = SK_EPaper_Share::get_network_labels();

        return isset( $labels[ $network ] ) ? $labels[ $network ] : $network;
    }

    /**
     * Name of a shared page and the address that opens it.
     *
     * @param int $post_id ePaper post ID.
     * @param int $page_id Page attachment ID, or 0.
     * @return array array( text, url ).
     */
    protected static function describe_page( $post_id, $page_id ) {
        if ( ! $page_id ) {
            return array( __( 'Whole edition', 'sk-epaper-manager' ), get_permalink( $post_id ) );
        }

        $at = array_search( $page_id, array_map( 'absint', array_values( SK_EPaper_Renderer::get_images( $post_id ) ) ), true );

        if ( false === $at ) {
            return array( __( 'A page removed since', 'sk-epaper-manager' ), get_permalink( $post_id ) );
        }

        /* translators: %s: Page number */
        $text  = sprintf( __( 'Page %s', 'sk-epaper-manager' ), number_format_i18n( $at + 1 ) );
        $label = SK_EPaper_Renderer::get_page_label( $page_id, SK_EPaper_Renderer::get_page_labels( $post_id ) );

        return array( '' !== $label ? $text . ' – ' . $label : $text, SK_EPaper_Share::get_page_url( $post_id, $at + 1 ) );
    }

    /**
     * The Shares card on the Analytics screen.
     *
     * @return void
     */
    public static function render_card() {
        $networks = self::get_network_totals();
        ?>
        <div class="sk-epaper-dashboard-section" style="margin-top: 25px;">
            <div class="sk-dashboard-card" id="sk-epaper-shares">
                <div class="sk-card-title-row">
                    <h2>
                        <span class="dashicons dashicons-share"></span>
                        <?php esc_html_e( 'Most Shared Pages', 'sk-epaper-manager' ); ?>
                    </h2>
                </div>
                <?php if ( ! $networks ) : ?>
                    <?php if ( SK_EPaper_Share::is_enabled() ) : ?>
                        <p><?php esc_html_e( 'No shares yet. When a reader presses a share button, the page and the network are counted here.', 'sk-epaper-manager' ); ?></p>
                    <?php else : ?>
                        <p>
                            <?php esc_html_e( 'Share buttons are switched off. Turn them on to see which pages your readers share.', 'sk-epaper-manager' ); ?>
                            <a href="<?php echo esc_url( admin_url( 'edit.php?post_type=epaper&page=sk-epaper-settings' ) ); ?>"><?php esc_html_e( 'Open Settings', 'sk-epaper-manager' ); ?></a>
                        </p>
                    <?php endif; ?>
                <?php else : ?>
                    <p>
                        <?php foreach ( $networks as $network => $total ) : ?>
                            <span class="sk-meta-tag"><?php echo esc_html( self::get_label( $network ) ); ?>: <strong><?php echo esc_html( number_format_i18n( $total ) ); ?></strong></span>
                        <?php endforeach; ?>
                    </p>
                    <table class="wp-list-table widefat fixed striped sk-analytics-table">
                        <thead>
                            <tr>
                                <th style="width: 40%;"><?php esc_html_e( 'Edition Title', 'sk-epaper-manager' ); ?></th>
                                <th style="width: 20%;"><?php esc_html_e( 'Page', 'sk-epaper-manager' ); ?></th>
                                <th><?php esc_html_e( 'Shared on', 'sk-epaper-manager' ); ?></th>
                                <th style="width: 12%; text-align: center;"><?php esc_html_e( 'Shares', 'sk-epaper-manager' ); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            foreach ( self::get_top_pages() as $row ) :
                                list( $text, $url ) = self::describe_page( $row['post_id'], $row['page_id'] );
                                $split              = array();

                                foreach ( $row['networks'] as $network => $total ) {
                                    $split[] = self::get_label( $network ) . ' ' . number_format_i18n( $total );
                                }
                                ?>
                                <tr>
                                    <td><strong><a class="sk-edition-link" target="_blank" href="<?php echo esc_url( get_permalink( $row['post_id'] ) ); ?>"><?php echo esc_html( SK_EPaper_Nav::get_full_title( $row['post_id'] ) ); ?></a></strong></td>
                                    <td><a target="_blank" href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $text ); ?></a></td>
                                    <td><?php echo esc_html( implode( ', ', $split ) ); ?></td>
                                    <td style="text-align: center;"><strong><?php echo esc_html( number_format_i18n( $row['total'] ) ); ?></strong></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
                <p class="description"><?php esc_html_e( 'All editions, since version 2.4. A press of a share button counts once per reader, page and network a day; whether the message was then sent is not known. The totals stay on your own site and do not say who shared.', 'sk-epaper-manager' ); ?></p>
            </div>
        </div>
        <?php
    }
}
