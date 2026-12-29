<?php
/**
 * Archive calendar: one month at a time, with every day that has an edition
 * marked and linked.
 *
 * Printed on the server and usable without JavaScript. The reader script only
 * swaps the month in place instead of reloading the page.
 *
 * @package SK_ePaper_Manager
 * @since   2.4.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Archive calendar.
 */
class SK_EPaper_Calendar {

    /**
     * Request argument holding the month on show. Not a filter: it never
     * changes which editions are listed.
     */
    const ARG = 'sk_cal';

    /**
     * City and language the archive is narrowed to, by page or by filter.
     *
     * @return array taxonomy => WP_Term.
     */
    protected static function get_context() {
        $filters = SK_EPaper_CPT::get_archive_filters();
        $context = array();

        foreach ( array(
            'epaper_edition'  => $filters['edition'],
            'epaper_language' => $filters['language'],
        ) as $taxonomy => $slug ) {
            $term = null;

            if ( is_tax( $taxonomy ) ) {
                $term = get_queried_object();
            } elseif ( '' !== $slug ) {
                $term = get_term_by( 'slug', $slug, $taxonomy );
            }

            if ( $term instanceof WP_Term ) {
                $context[ $taxonomy ] = $term;
            }
        }

        return $context;
    }

    /**
     * FROM and WHERE for published editions dated up to today.
     *
     * @param array $context taxonomy => WP_Term.
     * @return string Prepared SQL.
     */
    protected static function get_sql( $context ) {
        global $wpdb;

        $sql = $wpdb->prepare(
            "FROM {$wpdb->postmeta} pm
             INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
             WHERE pm.meta_key = %s
               AND pm.meta_value >= '1000-01-01'
               AND pm.meta_value <= %s
               AND p.post_type = 'epaper'
               AND p.post_status = 'publish'",
            SK_EPAPER_PREFIX . 'edition_date',
            current_time( 'Y-m-d' )
        );

        foreach ( $context as $taxonomy => $term ) {
            // Child terms too, the same as the listing below the calendar.
            $children = get_term_children( $term->term_id, $taxonomy );
            $ids      = array_map( 'absint', array_merge( array( $term->term_id ), is_array( $children ) ? $children : array() ) );

            $sql .= " AND p.ID IN (
                SELECT tr.object_id FROM {$wpdb->term_relationships} tr
                INNER JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id
                WHERE tt.term_id IN (" . implode( ',', $ids ) . ') )';
        }

        return $sql;
    }

    /**
     * Months with at least one edition, newest first.
     *
     * @param array $context taxonomy => WP_Term.
     * @return string[] YYYY-MM.
     */
    protected static function get_months( $context ) {
        global $wpdb;

        $sql = self::get_sql( $context );
        $key = 'sk_epaper_cal_' . md5( $sql . wp_cache_get_last_changed( 'posts' ) . wp_cache_get_last_changed( 'terms' ) );

        $months = wp_cache_get( $key, 'sk_epaper' );

        if ( ! is_array( $months ) ) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- prepared in get_sql().
            $months = (array) $wpdb->get_col( "SELECT DISTINCT LEFT( pm.meta_value, 7 ) AS ym {$sql} ORDER BY ym DESC" );
            $months = array_values( array_filter( $months, array( __CLASS__, 'is_month' ) ) );

            wp_cache_set( $key, $months, 'sk_epaper', HOUR_IN_SECONDS );
        }

        return $months;
    }

    /**
     * Editions of one month, by day.
     *
     * @param string $month   YYYY-MM.
     * @param array  $context taxonomy => WP_Term.
     * @return array Y-m-d => array( 'count' => int, 'id' => int ).
     */
    protected static function get_days( $month, $context ) {
        global $wpdb;

        $sql = self::get_sql( $context );

        // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- $sql is prepared in get_sql().
        $rows = $wpdb->get_results(
            "SELECT pm.meta_value AS day, COUNT( DISTINCT p.ID ) AS editions, MAX( p.ID ) AS id {$sql}"
            . $wpdb->prepare( ' AND pm.meta_value LIKE %s', $wpdb->esc_like( $month . '-' ) . '%' )
            . ' GROUP BY pm.meta_value'
        );
        // phpcs:enable

        $days = array();

        foreach ( (array) $rows as $row ) {
            $days[ $row->day ] = array(
                'count' => (int) $row->editions,
                'id'    => (int) $row->id,
            );
        }

        return $days;
    }

    /**
     * Whether a value is a real month.
     *
     * @param mixed $value Value.
     * @return bool
     */
    public static function is_month( $value ) {
        return is_string( $value ) && (bool) preg_match( '/^\d{4}-(0[1-9]|1[0-2])$/', $value );
    }

    /**
     * Month to show: the one asked for, else the one being filtered, else the
     * newest. A month without editions falls back to the closest older one.
     *
     * @param string[] $months Months with editions, newest first.
     * @return string YYYY-MM.
     */
    protected static function get_current_month( $months ) {
        $filters = SK_EPaper_CPT::get_archive_filters();
        $wanted  = self::get_requested_month();

        if ( '' === $wanted ) {
            $wanted = '' !== $filters['date'] ? substr( $filters['date'], 0, 7 ) : $filters['month'];
        }

        if ( '' === $wanted ) {
            return $months[0];
        }

        foreach ( $months as $month ) {
            if ( $month <= $wanted ) {
                return $month;
            }
        }

        return end( $months );
    }

    /**
     * Month asked for in the address.
     *
     * @return string YYYY-MM, or ''.
     */
    protected static function get_requested_month() {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only navigation of a public listing.
        $month = isset( $_GET[ self::ARG ] ) && is_string( $_GET[ self::ARG ] ) ? sanitize_text_field( wp_unslash( $_GET[ self::ARG ] ) ) : '';

        return self::is_month( $month ) ? $month : '';
    }

    /**
     * Arrow to another month.
     *
     * @param string $month YYYY-MM, or '' at either end.
     * @param string $which prev|next.
     * @param string $url   Listing address.
     * @return string
     */
    protected static function render_arrow( $month, $which, $url ) {
        $icon = '<span class="dashicons dashicons-arrow-' . ( 'prev' === $which ? 'left' : 'right' ) . '-alt2" aria-hidden="true"></span>';

        if ( '' === $month ) {
            return '<span class="epaper-cal-arrow is-off">' . $icon . '</span>';
        }

        $label = date_i18n( 'F Y', strtotime( $month . '-01' ) );

        return '<a class="epaper-cal-arrow" rel="nofollow" data-cal="' . esc_attr( $which ) . '" href="' . esc_url( add_query_arg( self::ARG, $month, $url ) ) . '"'
            . ' title="' . esc_attr( $label ) . '" aria-label="' . esc_attr( $label ) . '">' . $icon . '</a>';
    }

    /**
     * One day.
     *
     * @param string     $date  Y-m-d.
     * @param array|null $found Its editions, from get_days().
     * @param string     $url   Listing address.
     * @return string
     */
    protected static function render_day( $date, $found, $url ) {
        $filters = SK_EPaper_CPT::get_archive_filters();
        $number  = number_format_i18n( (int) substr( $date, 8 ) );
        $class   = current_time( 'Y-m-d' ) === $date ? ' class="is-today"' : '';

        if ( ! $found ) {
            return '<td' . $class . '><span>' . esc_html( $number ) . '</span></td>';
        }

        // One edition opens at once; several are listed to choose from.
        $href  = 1 === $found['count'] ? get_permalink( $found['id'] ) : add_query_arg( 'sk_date', $date, $url );
        $label = sprintf(
            /* translators: 1: Date, 2: Number of editions */
            _n( '%1$s: %2$s edition', '%1$s: %2$s editions', $found['count'], 'sk-epaper-manager' ),
            date_i18n( get_option( 'date_format' ), strtotime( $date ) ),
            number_format_i18n( $found['count'] )
        );

        return '<td' . $class . '><a href="' . esc_url( $href ) . '" title="' . esc_attr( $label ) . '" aria-label="' . esc_attr( $label ) . '"'
            . ( $filters['date'] === $date ? ' aria-current="date"' : '' ) . '>' . esc_html( $number ) . '</a></td>';
    }

    /**
     * The calendar for the archive page being viewed.
     *
     * @param string $listing_url Address of the listing, without filters.
     * @return string '' when switched off or when no edition has a date.
     */
    public static function render( $listing_url ) {
        global $wp_locale;

        /**
         * Filter whether the archive shows the calendar.
         *
         * @since 2.4.0
         *
         * @param bool $show Default decision, from Settings.
         */
        if ( ! apply_filters( 'sk_epaper_show_calendar', (bool) SK_EPaper_Settings::get( 'show_calendar' ) ) ) {
            return '';
        }

        $context = self::get_context();
        $months  = self::get_months( $context );

        if ( ! $months ) {
            return '';
        }

        $month = self::get_current_month( $months );
        $at    = (int) array_search( $month, $months, true );
        $days  = self::get_days( $month, $context );
        $keep  = array();

        if ( isset( $context['epaper_edition'] ) && ! is_tax( 'epaper_edition' ) ) {
            $keep['sk_edition'] = $context['epaper_edition']->slug;
        }

        if ( isset( $context['epaper_language'] ) && ! is_tax( 'epaper_language' ) ) {
            $keep['sk_language'] = $context['epaper_language']->slug;
        }

        $url   = add_query_arg( $keep, $listing_url );
        $first = strtotime( $month . '-01' );
        $start = (int) get_option( 'start_of_week', 0 );
        $blank = ( (int) gmdate( 'w', $first ) - $start + 7 ) % 7;
        $total = (int) gmdate( 't', $first );
        $open  = '' !== self::get_requested_month();

        ob_start();
        ?>
        <details class="epaper-calendar"<?php echo $open ? ' open' : ''; ?>>
            <summary>
                <span class="dashicons dashicons-calendar-alt" aria-hidden="true"></span>
                <?php esc_html_e( 'Pick a day from the calendar', 'sk-epaper-manager' ); ?>
            </summary>
            <div class="epaper-cal-month">
                <form class="epaper-cal-head" method="get" action="<?php echo esc_url( $listing_url ); ?>">
                    <?php echo self::render_arrow( isset( $months[ $at + 1 ] ) ? $months[ $at + 1 ] : '', 'prev', $url ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in render_arrow(). ?>
                    <?php
                    // A GET form drops the query string of its action, which holds the whole address on sites without pretty permalinks.
                    wp_parse_str( (string) wp_parse_url( $url, PHP_URL_QUERY ), $fields );

                    foreach ( $fields as $name => $value ) :
                        if ( is_string( $value ) ) :
                            ?>
                            <input type="hidden" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $value ); ?>">
                            <?php
                        endif;
                    endforeach;
                    ?>
                    <select name="<?php echo esc_attr( self::ARG ); ?>" data-cal="month" aria-label="<?php esc_attr_e( 'Month', 'sk-epaper-manager' ); ?>">
                        <?php foreach ( $months as $option ) : ?>
                            <option value="<?php echo esc_attr( $option ); ?>" <?php selected( $option, $month ); ?>><?php echo esc_html( date_i18n( 'F Y', strtotime( $option . '-01' ) ) ); ?></option>
                        <?php endforeach; ?>
                    </select>
                    <noscript><button type="submit"><?php esc_html_e( 'Go', 'sk-epaper-manager' ); ?></button></noscript>
                    <?php echo self::render_arrow( $at > 0 ? $months[ $at - 1 ] : '', 'next', $url ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in render_arrow(). ?>
                </form>
                <table>
                    <caption class="screen-reader-text"><?php echo esc_html( date_i18n( 'F Y', $first ) ); ?></caption>
                    <thead>
                        <tr>
                            <?php
                            for ( $i = 0; $i < 7; $i++ ) :
                                $weekday = $wp_locale->get_weekday( ( $start + $i ) % 7 );
                                ?>
                                <th scope="col" abbr="<?php echo esc_attr( $weekday ); ?>"><?php echo esc_html( $wp_locale->get_weekday_abbrev( $weekday ) ); ?></th>
                            <?php endfor; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <?php
                            echo str_repeat( '<td></td>', $blank ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed markup.

                            for ( $day = 1; $day <= $total; $day++ ) {
                                $date = $month . '-' . str_pad( (string) $day, 2, '0', STR_PAD_LEFT );

                                echo self::render_day( $date, isset( $days[ $date ] ) ? $days[ $date ] : null, $url ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in render_day().

                                if ( 0 === ( $blank + $day ) % 7 && $day < $total ) {
                                    echo '</tr><tr>';
                                }
                            }

                            echo str_repeat( '<td></td>', ( 7 - ( $blank + $total ) % 7 ) % 7 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed markup.
                            ?>
                        </tr>
                    </tbody>
                </table>
            </div>
            <span class="screen-reader-text" role="status"></span>
        </details>
        <?php
        return ob_get_clean();
    }
}
