<?php
/**
 * Moving between editions: the edition bar above the reader, editions close to
 * the open date, and titles that name the date and city.
 *
 * A daily often gives every edition the same title, so the title alone cannot
 * tell a reader which day or city is open.
 *
 * @package SK_ePaper_Manager
 * @since   2.4.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Edition bar, neighbouring editions and descriptive titles.
 */
class SK_EPaper_Nav {

    /**
     * Most cities listed in the bar's menu.
     */
    const MAX_CITIES = 50;

    /**
     * The edition date the publisher entered.
     *
     * @param int $post_id ePaper post ID.
     * @return string Y-m-d, or '' when there is no valid date.
     */
    public static function get_date( $post_id ) {
        $date = (string) get_post_meta( $post_id, SK_EPAPER_PREFIX . 'edition_date', true );

        if ( ! preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', $date, $part ) || ! checkdate( (int) $part[2], (int) $part[3], (int) $part[1] ) ) {
            return '';
        }

        return $date;
    }

    /**
     * Date in the site's own format.
     *
     * @param string $date Y-m-d.
     * @return string
     */
    protected static function format_date( $date ) {
        return date_i18n( get_option( 'date_format' ), strtotime( $date ) );
    }

    /**
     * Short date for the arrows; the year only when it differs.
     *
     * @param string $date Y-m-d.
     * @param string $open Y-m-d of the open edition.
     * @return string
     */
    protected static function format_short( $date, $open ) {
        $format = substr( $date, 0, 4 ) === substr( $open, 0, 4 )
            /* translators: Short date without a year, see https://www.php.net/manual/datetime.format.php */
            ? _x( 'j M', 'short date format', 'sk-epaper-manager' )
            /* translators: Short date with a year, see https://www.php.net/manual/datetime.format.php */
            : _x( 'j M Y', 'short date format', 'sk-epaper-manager' );

        return date_i18n( $format, strtotime( $date ) );
    }

    /**
     * Terms of an edition.
     *
     * @param int    $post_id  ePaper post ID.
     * @param string $taxonomy Taxonomy.
     * @return WP_Term[]
     */
    protected static function get_terms_of( $post_id, $taxonomy ) {
        $terms = get_the_terms( $post_id, $taxonomy );

        return is_array( $terms ) ? array_values( $terms ) : array();
    }

    /* ---------------------------------------------------------------------
       Titles
    --------------------------------------------------------------------- */

    /**
     * Whether a text already names a date, in any common way of writing it.
     *
     * "4 April 2026", "4-4-2026", "2026-04-04" and the site's own format all
     * count. Hindi, Bengali, Urdu and Arabic digits are read as well.
     *
     * @param string $text Text to look in.
     * @param string $date Y-m-d.
     * @return bool
     */
    protected static function mentions_date( $text, $date ) {
        if ( false !== strpos( $text, self::format_date( $date ) ) ) {
            return true;
        }

        $digits = array();

        foreach ( array( '०१२३४५६७८९', '০১২৩৪৫৬৭৮৯', '۰۱۲۳۴۵۶۷۸۹', '٠١٢٣٤٥٦٧٨٩' ) as $set ) {
            foreach ( preg_split( '//u', $set, -1, PREG_SPLIT_NO_EMPTY ) as $value => $digit ) {
                $digits[ $digit ] = (string) $value;
            }
        }

        preg_match_all( '/\d+/', strtr( $text, $digits ), $found );
        $numbers = array_map( 'intval', $found[0] );

        list( $year, $month, $day ) = array_map( 'intval', explode( '-', $date ) );

        if ( in_array( str_replace( '-', '', $date ), $found[0], true ) ) {
            return true;
        }

        if ( in_array( $year, $numbers, true ) ) {
            return in_array( $day, $numbers, true );
        }

        // 04-12-26: a two digit year only counts next to both other numbers.
        return 3 <= count( $numbers ) && ! array_diff( array( $day, $month, $year % 100 ), $numbers );
    }

    /**
     * Whether a text contains a name, ignoring case.
     *
     * @param string $text Text to look in.
     * @param string $name Name to find.
     * @return bool
     */
    protected static function mentions_name( $text, $name ) {
        return (bool) preg_match( '/' . preg_quote( $name, '/' ) . '/iu', $text );
    }

    /**
     * City and date that a text does not mention yet, ready to be added to it.
     *
     * @param int    $post_id ePaper post ID.
     * @param string $text    Plain text.
     * @return string For example ", Karachi – 28 December 2026", or ''.
     */
    protected static function get_missing_details( $post_id, $text ) {
        $details = '';
        $cities  = self::get_terms_of( $post_id, 'epaper_edition' );
        $date    = self::get_date( $post_id );

        // An edition filed under several cities is not "the Karachi edition".
        if ( 1 === count( $cities ) ) {
            $city = self::plain( $cities[0]->name );

            if ( '' !== $city && ! self::mentions_name( $text, $city ) ) {
                $details .= ', ' . $city;
            }
        }

        if ( '' !== $date && ! self::mentions_date( $text, $date ) ) {
            $details .= ' – ' . self::format_date( $date );
        }

        return $details;
    }

    /**
     * Plain text version of a stored title or name.
     *
     * @param string $text Raw text.
     * @return string
     */
    protected static function plain( $text ) {
        return html_entity_decode( wp_strip_all_tags( (string) $text ), ENT_QUOTES, get_bloginfo( 'charset' ) );
    }

    /**
     * Edition title with its city and date, unless it names them already.
     *
     * Used for the browser tab, share text and link previews. The title the
     * publisher typed is never changed in the database or on the cards.
     *
     * @param int $post_id ePaper post ID.
     * @return string Plain text.
     */
    public static function get_full_title( $post_id ) {
        $title = self::plain( get_the_title( $post_id ) );
        $full  = trim( $title . self::get_missing_details( $post_id, $title ), ' ,–' );

        /**
         * Filter the title used for the browser tab, sharing and link previews.
         *
         * @since 2.4.0
         *
         * @param string $full    Title with city and date.
         * @param int    $post_id ePaper post ID.
         * @param string $title   Title as the publisher typed it.
         */
        return (string) apply_filters( 'sk_epaper_full_title', $full, $post_id, $title );
    }

    /**
     * Browser tab title, when no SEO plugin is in charge of it.
     *
     * @param array $parts Title parts.
     * @return array
     */
    public static function filter_title_parts( $parts ) {
        if ( is_singular( 'epaper' ) && is_array( $parts ) && ! empty( $parts['title'] ) ) {
            $parts['title'] = self::add_to_title( $parts['title'] );
        }

        return $parts;
    }

    /**
     * Add the city and date to a title made by WordPress or an SEO plugin.
     *
     * Only where the edition's own title appears in it, so an SEO title that
     * somebody wrote by hand is left as it is. Safe to run twice.
     *
     * @param string $seo_title Title about to be printed.
     * @return string
     */
    public static function add_to_title( $seo_title ) {
        if ( ! is_string( $seo_title ) || ! is_singular( 'epaper' ) ) {
            return $seo_title;
        }

        $post_id = (int) get_queried_object_id();
        $title   = self::plain( get_the_title( $post_id ) );
        $full    = self::get_full_title( $post_id );

        if ( '' === $title || $full === $title || false !== strpos( self::plain( $seo_title ), $full ) ) {
            return $seo_title;
        }

        foreach ( array( get_the_title( $post_id ), $title, get_post_field( 'post_title', $post_id, 'raw' ) ) as $needle ) {
            $at = '' === $needle ? false : strpos( $seo_title, $needle );

            if ( false !== $at ) {
                return substr_replace( $seo_title, $full, $at, strlen( $needle ) );
            }
        }

        return $seo_title;
    }

    /* ---------------------------------------------------------------------
       Finding editions
    --------------------------------------------------------------------- */

    /**
     * Published editions before or after a date, nearest first.
     *
     * @param string $date      Y-m-d.
     * @param string $compare   One of < <= > >=.
     * @param int    $count     How many.
     * @param array  $tax_query Optional tax_query.
     * @return WP_Post[]
     */
    protected static function query_by_date( $date, $compare, $count, $tax_query = array() ) {
        $order = '<' === $compare[0] ? 'DESC' : 'ASC';
        $args  = array(
            'post_type'           => 'epaper',
            'post_status'         => 'publish',
            'has_password'        => false,
            'posts_per_page'      => $count,
            'ignore_sticky_posts' => true,
            'no_found_rows'       => true,
            // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
            'meta_query'          => array(
                'relation' => 'AND',
                'sk_date'  => array(
                    'key'     => SK_EPAPER_PREFIX . 'edition_date',
                    'value'   => $date,
                    'compare' => $compare,
                ),
                // An empty date sorts before every real one.
                'sk_valid' => array(
                    'key'     => SK_EPAPER_PREFIX . 'edition_date',
                    'value'   => '1000-01-01',
                    'compare' => '>=',
                ),
            ),
            'orderby'             => array(
                'sk_date' => $order,
                'date'    => 'DESC',
            ),
        );

        if ( $tax_query ) {
            // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
            $args['tax_query'] = $tax_query;
        }

        return get_posts( $args );
    }

    /**
     * Editions closest in time to a date, on either side of it.
     *
     * @param string $date      Y-m-d.
     * @param int    $count     How many.
     * @param array  $tax_query Optional tax_query.
     * @param int[]  $skip      Edition IDs to leave out.
     * @return WP_Post[] Newest first.
     */
    public static function get_nearby( $date, $count, $tax_query = array(), $skip = array() ) {
        $fetch = $count + count( $skip );
        $near  = array();

        foreach ( array( '<=', '>' ) as $compare ) {
            foreach ( self::query_by_date( $date, $compare, $fetch, $tax_query ) as $post ) {
                if ( ! in_array( (int) $post->ID, $skip, true ) ) {
                    $near[] = array(
                        'post'  => $post,
                        'date'  => self::get_date( $post->ID ),
                        'days'  => abs( strtotime( self::get_date( $post->ID ) ) - strtotime( $date ) ),
                        'order' => count( $near ),
                    );
                }
            }
        }

        // Older wins a tie: it is listed first above.
        usort(
            $near,
            static function ( $a, $b ) {
                return $a['days'] === $b['days'] ? $a['order'] - $b['order'] : ( $a['days'] < $b['days'] ? -1 : 1 );
            }
        );

        $near = array_slice( $near, 0, $count );

        usort(
            $near,
            static function ( $a, $b ) {
                return $a['date'] === $b['date'] ? $a['order'] - $b['order'] : strcmp( $b['date'], $a['date'] );
            }
        );

        return wp_list_pluck( $near, 'post' );
    }

    /**
     * Previous and next edition of the same city and language.
     *
     * Where the open edition is the only one of its city in its language, any
     * language of that city will do.
     *
     * @param int    $post_id ePaper post ID.
     * @param string $date    Its date.
     * @return array array( 'prev' => WP_Post|null, 'next' => WP_Post|null ).
     */
    protected static function get_neighbours( $post_id, $date ) {
        $near = array(
            'prev' => null,
            'next' => null,
        );

        if ( '' === $date ) {
            return $near;
        }

        $tax_query = array();

        foreach ( array( 'epaper_edition', 'epaper_language' ) as $taxonomy ) {
            $terms = self::get_terms_of( $post_id, $taxonomy );

            if ( $terms ) {
                $tax_query[ $taxonomy ] = array(
                    'taxonomy'         => $taxonomy,
                    'field'            => 'term_id',
                    'terms'            => wp_list_pluck( $terms, 'term_id' ),
                    'include_children' => false,
                );
            }
        }

        do {
            foreach ( array(
                'prev' => '<',
                'next' => '>',
            ) as $which => $compare ) {
                $found          = self::query_by_date( $date, $compare, 1, array_values( $tax_query ) );
                $near[ $which ] = $found ? $found[0] : null;
            }

            $retry = ! $near['prev'] && ! $near['next'] && isset( $tax_query['epaper_language'] );
            unset( $tax_query['epaper_language'] );
        } while ( $retry );

        return $near;
    }

    /**
     * For every city, its edition closest to a date.
     *
     * One grouped query finds the closest dates and a second fetches those
     * editions, however many cities there are.
     *
     * @param string $date      Y-m-d.
     * @param int[]  $languages Optional language term_taxonomy_ids to require.
     * @return array term_id => array( 'id' => edition ID, 'date' => Y-m-d ).
     */
    protected static function query_cities( $date, $languages = array() ) {
        global $wpdb;

        $languages = array_map( 'absint', $languages );
        $in        = $languages ? ' AND p.ID IN ( SELECT object_id FROM ' . $wpdb->term_relationships . ' WHERE term_taxonomy_id IN (' . implode( ',', $languages ) . ') )' : '';
        $from      = "FROM {$wpdb->term_taxonomy} tt
             INNER JOIN {$wpdb->term_relationships} tr ON tr.term_taxonomy_id = tt.term_taxonomy_id
             INNER JOIN {$wpdb->posts} p ON p.ID = tr.object_id
             INNER JOIN {$wpdb->postmeta} pm ON pm.post_id = p.ID
             WHERE tt.taxonomy = 'epaper_edition'
               AND p.post_type = 'epaper'
               AND p.post_status = 'publish'
               AND p.post_password = ''
               AND pm.meta_key = %s
               AND pm.meta_value >= '1000-01-01'{$in}";
        $meta_key  = SK_EPAPER_PREFIX . 'edition_date';

        // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders, PluginCheck.Security.DirectDB.UnescapedDBParameter -- $from holds table names and integers only; get_cities() caches the result.
        $rows = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT tt.term_id AS term_id,
                        MAX( CASE WHEN pm.meta_value <= %s THEN pm.meta_value END ) AS older,
                        MIN( CASE WHEN pm.meta_value > %s THEN pm.meta_value END ) AS newer
                 {$from}
                 GROUP BY tt.term_id",
                $date,
                $date,
                $meta_key
            )
        );

        $closest = array();

        foreach ( (array) $rows as $row ) {
            if ( $row->older && $row->newer ) {
                $back    = strtotime( $date ) - strtotime( $row->older );
                $forward = strtotime( $row->newer ) - strtotime( $date );

                $closest[ (int) $row->term_id ] = $back <= $forward ? $row->older : $row->newer;
            } else {
                $closest[ (int) $row->term_id ] = $row->older ? $row->older : $row->newer;
            }
        }

        if ( ! $closest ) {
            return array();
        }

        $dates = array_values( array_unique( $closest ) );
        $rows  = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT tt.term_id AS term_id, p.ID AS id, pm.meta_value AS edition_date
                 {$from}
                 AND pm.meta_value IN (" . implode( ',', array_fill( 0, count( $dates ), '%s' ) ) . ')
                 ORDER BY p.post_date ASC, p.ID ASC',
                array_merge( array( $meta_key ), $dates )
            )
        );
        // phpcs:enable

        $cities = array();

        // Two editions on one day: the one published last wins.
        foreach ( (array) $rows as $row ) {
            $term_id = (int) $row->term_id;

            if ( isset( $closest[ $term_id ] ) && $closest[ $term_id ] === $row->edition_date ) {
                $cities[ $term_id ] = array(
                    'id'   => (int) $row->id,
                    'date' => $row->edition_date,
                );
            }
        }

        return $cities;
    }

    /**
     * Other cities, each with its edition closest to the open one.
     *
     * The open edition's language is preferred; a city that never publishes in
     * it is still listed.
     *
     * @param int    $post_id ePaper post ID.
     * @param string $date    Its date.
     * @return array List of array( 'name', 'id', 'date' ), by name.
     */
    protected static function get_cities( $post_id, $date ) {
        $own = wp_list_pluck( self::get_terms_of( $post_id, 'epaper_edition' ), 'term_id' );

        if ( ! $own || '' === $date ) {
            return array();
        }

        $languages = wp_list_pluck( self::get_terms_of( $post_id, 'epaper_language' ), 'term_taxonomy_id' );
        $key       = 'sk_epaper_cities_' . md5( $date . '|' . implode( ',', $languages ) . '|' . wp_cache_get_last_changed( 'posts' ) . '|' . wp_cache_get_last_changed( 'terms' ) );
        $found     = wp_cache_get( $key, 'sk_epaper' );

        if ( ! is_array( $found ) ) {
            $found = $languages ? self::query_cities( $date, $languages ) : array();
            $found = $found + self::query_cities( $date );

            wp_cache_set( $key, $found, 'sk_epaper', HOUR_IN_SECONDS );
        }

        $found = array_diff_key( $found, array_flip( $own ) );

        if ( ! $found ) {
            return array();
        }

        $terms = get_terms(
            array(
                'taxonomy' => 'epaper_edition',
                'include'  => array_keys( $found ),
                'orderby'  => 'name',
                'number'   => self::MAX_CITIES,
            )
        );

        $cities = array();

        foreach ( is_array( $terms ) ? $terms : array() as $term ) {
            // Filed under both cities: choosing it would only reload the page.
            if ( (int) $post_id !== $found[ $term->term_id ]['id'] ) {
                $cities[] = array( 'name' => $term->name ) + $found[ $term->term_id ];
            }
        }

        return $cities;
    }

    /* ---------------------------------------------------------------------
       Edition bar
    --------------------------------------------------------------------- */

    /**
     * One arrow of the bar.
     *
     * @param WP_Post|null $post  Edition to link to.
     * @param string       $open  Date of the open edition.
     * @param string       $which prev|next.
     * @return string
     */
    protected static function render_arrow( $post, $open, $which ) {
        if ( ! $post ) {
            return '<span class="epaper-bar-arrow epaper-bar-' . esc_attr( $which ) . '"></span>';
        }

        $date  = self::get_date( $post->ID );

        if ( 'prev' === $which ) {
            /* translators: %s: Edition date */
            $label = __( 'Previous edition: %s', 'sk-epaper-manager' );
        } else {
            /* translators: %s: Edition date */
            $label = __( 'Next edition: %s', 'sk-epaper-manager' );
        }

        $label = sprintf( $label, self::format_date( $date ) );
        $icon  = '<span class="dashicons dashicons-arrow-' . ( 'prev' === $which ? 'left' : 'right' ) . '-alt2" aria-hidden="true"></span>';
        $text  = '<span>' . esc_html( self::format_short( $date, $open ) ) . '</span>';

        return '<a class="epaper-bar-arrow epaper-bar-' . esc_attr( $which ) . '" href="' . esc_url( get_permalink( $post ) ) . '"'
            . ' title="' . esc_attr( $label ) . '" aria-label="' . esc_attr( $label ) . '">'
            . ( 'prev' === $which ? $icon . $text : $text . $icon ) . '</a>';
    }

    /**
     * The bar above the reader: previous day, date and city, next day.
     *
     * Only on the edition's own page; an embedded reader stays as it was.
     *
     * @param int $post_id ePaper post ID.
     * @return string
     */
    public static function render_bar( $post_id ) {
        $show = (bool) SK_EPaper_Settings::get( 'show_edition_bar' ) && SK_EPaper_Share::is_main_viewer( $post_id );

        /**
         * Filter whether the edition bar is shown above a reader.
         *
         * @since 2.4.0
         *
         * @param bool $show    Default decision.
         * @param int  $post_id ePaper post ID.
         */
        if ( ! apply_filters( 'sk_epaper_show_edition_bar', $show, $post_id ) ) {
            return '';
        }

        $date  = self::get_date( $post_id );
        $names = wp_list_pluck( self::get_terms_of( $post_id, 'epaper_edition' ), 'name' );

        if ( '' === $date && ! $names ) {
            return '';
        }

        $near = self::get_neighbours( $post_id, $date );
        $html = '<nav class="epaper-edition-bar" aria-label="' . esc_attr__( 'Other editions', 'sk-epaper-manager' ) . '">';

        $html .= self::render_arrow( $near['prev'], $date, 'prev' );
        $html .= '<div class="epaper-bar-current">';

        if ( '' !== $date ) {
            $html .= '<time datetime="' . esc_attr( $date ) . '">' . esc_html( self::format_date( $date ) ) . '</time>';
        }

        if ( $names ) {
            $name   = esc_html( implode( ', ', $names ) );
            $cities = self::get_cities( $post_id, $date );

            if ( $cities ) {
                $html .= '<details class="epaper-bar-cities"><summary title="' . esc_attr__( 'Choose another city', 'sk-epaper-manager' ) . '">' . $name . '</summary><ul>';

                foreach ( $cities as $city ) {
                    $html .= '<li><a href="' . esc_url( get_permalink( $city['id'] ) ) . '">' . esc_html( $city['name'] );

                    // No edition on this date: say which one opens instead.
                    if ( $city['date'] !== $date ) {
                        $html .= ' <small>' . esc_html( self::format_short( $city['date'], $date ) ) . '</small>';
                    }

                    $html .= '</a></li>';
                }

                $html .= '</ul></details>';
            } else {
                $html .= '<span class="epaper-bar-city">' . $name . '</span>';
            }
        }

        $html .= '</div>';
        $html .= self::render_arrow( $near['next'], $date, 'next' );

        return $html . '</nav>';
    }
}
