<?php
/**
 * One permanent link that always opens the newest edition.
 *
 * /epapers/latest/ and /epapers/latest/{city}/ redirect to the newest edition,
 * so a site menu, a WhatsApp group or a printed QR code never needs changing.
 * Add ?sk_language={slug} to narrow it to one language.
 *
 * @package SK_ePaper_Manager
 * @since   2.3.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Latest edition link.
 */
class SK_EPaper_Latest {

    const QUERY_VAR   = 'sk_epaper_latest';
    const EDITION_VAR = 'sk_epaper_latest_edition';
    const SLUG        = 'latest';

    /**
     * Rewrite slug of the ePaper post type.
     *
     * @return string
     */
    protected static function get_cpt_slug() {
        $object = get_post_type_object( 'epaper' );

        if ( $object && ! empty( $object->rewrite['slug'] ) ) {
            return trim( $object->rewrite['slug'], '/' );
        }

        return 'epapers';
    }

    /**
     * Rewrite rules, regex => query.
     *
     * @return array
     */
    protected static function rules() {
        $base = '^' . self::get_cpt_slug() . '/' . self::SLUG;

        return array(
            $base . '/?$'         => 'index.php?' . self::QUERY_VAR . '=1',
            $base . '/([^/]+)/?$' => 'index.php?' . self::QUERY_VAR . '=1&' . self::EDITION_VAR . '=$matches[1]',
        );
    }

    /**
     * Register the rules. Flushing happens once per upgrade in
     * SK_EPaper_CPT::check_flush_rules() and on activation.
     *
     * @return void
     */
    public static function add_rewrite_rules() {
        foreach ( self::rules() as $regex => $query ) {
            add_rewrite_rule( $regex, $query, 'top' );
        }
    }

    /**
     * Make our query vars public.
     *
     * @param array $vars Query vars.
     * @return array
     */
    public static function register_query_vars( $vars ) {
        $vars[] = self::QUERY_VAR;
        $vars[] = self::EDITION_VAR;

        return $vars;
    }

    /**
     * An edition whose own slug is "latest", created before 2.3.0.
     *
     * @return WP_Post|null
     */
    protected static function get_clashing_edition() {
        $post = get_page_by_path( self::SLUG, OBJECT, 'epaper' );

        return $post instanceof WP_Post ? $post : null;
    }

    /**
     * Keep new editions from taking the "latest" slug.
     *
     * An edition that already has it keeps it: its links are out in the world.
     *
     * @param bool   $is_bad    Whether the slug is unusable.
     * @param string $slug      Slug being checked.
     * @param string $post_type Post type.
     * @return bool
     */
    public static function reserve_slug( $is_bad, $slug, $post_type ) {
        if ( 'epaper' === $post_type && self::SLUG === $slug && ! self::get_clashing_edition() ) {
            return true;
        }

        return $is_bad;
    }

    /**
     * Whether the short link will resolve: permalinks on and rules flushed.
     *
     * @return bool
     */
    protected static function has_pretty_rules() {
        if ( '' === (string) get_option( 'permalink_structure' ) ) {
            return false;
        }

        $rules = get_option( 'rewrite_rules' );

        return is_array( $rules ) && ! array_diff_key( self::rules(), $rules );
    }

    /**
     * The permanent link.
     *
     * @param string $edition  Optional Edition (city) term slug.
     * @param string $language Optional Language term slug.
     * @return string
     */
    public static function get_url( $edition = '', $language = '' ) {
        $archive = (string) get_post_type_archive_link( 'epaper' );
        $clash   = '' === $edition ? self::get_clashing_edition() : null;

        if ( $archive && self::has_pretty_rules() && ! ( $clash && 'publish' === $clash->post_status ) ) {
            $path = self::SLUG . ( '' !== $edition ? '/' . $edition : '' );
            $url  = user_trailingslashit( trailingslashit( $archive ) . $path );
        } else {
            $url = add_query_arg( self::QUERY_VAR, '1', home_url( '/' ) );

            if ( '' !== $edition ) {
                $url = add_query_arg( self::EDITION_VAR, $edition, $url );
            }
        }

        if ( '' !== $language ) {
            $url = add_query_arg( 'sk_language', $language, $url );
        }

        return $url;
    }

    /**
     * Newest published edition by the date the publisher entered.
     *
     * An edition uploaded tonight but dated tomorrow is not the latest until
     * tomorrow. Two editions with the same date: the one published last wins.
     *
     * @param string $edition  Optional Edition term slug.
     * @param string $language Optional Language term slug.
     * @return int Post ID, or 0.
     */
    public static function get_latest_id( $edition = '', $language = '' ) {
        $args = array(
            'post_type'           => 'epaper',
            'post_status'         => 'publish',
            'posts_per_page'      => 1,
            'has_password'        => false,
            'fields'              => 'ids',
            'no_found_rows'       => true,
            'ignore_sticky_posts' => true,
            'orderby'             => 'date',
            'order'               => 'DESC',
        );

        $tax_query = array();

        if ( '' !== $edition ) {
            $tax_query[] = array(
                'taxonomy' => 'epaper_edition',
                'field'    => 'slug',
                'terms'    => $edition,
            );
        }

        if ( '' !== $language ) {
            $tax_query[] = array(
                'taxonomy' => 'epaper_language',
                'field'    => 'slug',
                'terms'    => $language,
            );
        }

        if ( $tax_query ) {
            // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
            $args['tax_query'] = $tax_query;
        }

        $dated = $args;
        // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
        $dated['meta_query'] = array(
            'sk_from' => array(
                'key'     => SK_EPAPER_PREFIX . 'edition_date',
                'value'   => array( '1000-01-01', current_time( 'Y-m-d' ) ),
                'compare' => 'BETWEEN',
            ),
        );
        $dated['orderby']    = array(
            'sk_from' => 'DESC',
            'date'    => 'DESC',
        );

        $ids = get_posts( $dated );

        // Nothing dated up to today: fall back to the newest one published.
        if ( ! $ids ) {
            $ids = get_posts( $args );
        }

        $post_id = $ids ? (int) $ids[0] : 0;

        /**
         * Filter which edition the latest edition link opens.
         *
         * @since 2.3.0
         *
         * @param int    $post_id  Edition ID, or 0 when there is none.
         * @param string $edition  Edition term slug, or ''.
         * @param string $language Language term slug, or ''.
         */
        return (int) apply_filters( 'sk_epaper_latest_id', $post_id, $edition, $language );
    }

    /**
     * [sk_epaper_latest_button] - a button to the newest edition.
     *
     * @param array $atts text, edition and language.
     * @return string
     */
    public static function button_shortcode( $atts ) {
        $atts = shortcode_atts(
            array(
                'text'     => __( "Read today's ePaper", 'sk-epaper-manager' ),
                'edition'  => '',
                'language' => '',
            ),
            $atts,
            'sk_epaper_latest_button'
        );

        if ( ! wp_style_is( SK_EPAPER_PREFIX . 'style', 'enqueued' ) ) {
            SK_EPaper_Renderer::enqueue_styles();
        }

        return sprintf(
            '<a class="sk-epaper-latest-button wp-element-button" href="%1$s">%2$s</a>',
            esc_url( self::get_url( sanitize_title( $atts['edition'] ), sanitize_title( $atts['language'] ) ) ),
            esc_html( $atts['text'] )
        );
    }

    /**
     * Send a latest edition request on its way, before the main query runs.
     *
     * @param WP $wp Current request.
     * @return void
     */
    public static function handle_request( $wp ) {
        if ( empty( $wp->query_vars[ self::QUERY_VAR ] ) ) {
            return;
        }

        $edition = isset( $wp->query_vars[ self::EDITION_VAR ] ) && is_string( $wp->query_vars[ self::EDITION_VAR ] )
            ? sanitize_title( $wp->query_vars[ self::EDITION_VAR ] )
            : '';

        // The bare path belongs to an older edition that really is called "latest".
        if ( '' === $edition && ! empty( $wp->matched_rule ) && isset( self::rules()[ $wp->matched_rule ] ) ) {
            $clash = self::get_clashing_edition();

            if ( $clash && 'publish' === $clash->post_status ) {
                $wp->query_vars = array(
                    'epaper'    => $clash->post_name,
                    'post_type' => 'epaper',
                    'name'      => $clash->post_name,
                );
                return;
            }
        }

        $language = SK_EPaper_CPT::get_archive_filters()['language'];

        // A mistyped city or language is a missing page, not somebody else's edition.
        if (
            ( '' !== $edition && ! get_term_by( 'slug', $edition, 'epaper_edition' ) ) ||
            ( '' !== $language && ! get_term_by( 'slug', $language, 'epaper_language' ) )
        ) {
            $wp->query_vars = array( 'error' => '404' );
            return;
        }

        $post_id = self::get_latest_id( $edition, $language );
        $target  = $post_id ? get_permalink( $post_id ) : '';

        // Nothing published yet: the listing is friendlier than an error for
        // somebody who scanned a printed code.
        if ( ! $target ) {
            $term   = '' !== $edition ? get_term_link( $edition, 'epaper_edition' ) : '';
            $target = $term && ! is_wp_error( $term ) ? $term : get_post_type_archive_link( 'epaper' );
        }

        if ( ! $target ) {
            return;
        }

        // The target changes every day, so neither browsers nor page caches
        // may keep this redirect.
        if ( ! defined( 'DONOTCACHEPAGE' ) ) {
            define( 'DONOTCACHEPAGE', true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- shared constant read by cache plugins.
        }

        nocache_headers();
        wp_safe_redirect( $target, 302, 'SK ePaper Manager' );
        exit;
    }
}
