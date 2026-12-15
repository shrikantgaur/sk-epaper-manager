<?php
/**
 * Block theme support for the ePaper single and archive views.
 *
 * Up to 2.1.x the plugin always served its classic PHP templates, which call
 * get_header() / get_footer(). Block themes (Twenty Twenty-Four, Twenty
 * Twenty-Five, ...) have no header.php or footer.php, so ePaper pages lost the
 * site header, navigation and footer and fell back to core's deprecated
 * placeholder header.
 *
 * Now, on block themes only:
 *
 * - WordPress 6.7+: the templates are registered with register_block_template(),
 *   so they show up in the Site Editor, can be customised there, and any
 *   single-epaper.html / archive-epaper.html the theme ships wins automatically.
 * - WordPress 5.9 - 6.6: the same template markup is rendered through core's
 *   template canvas, unless the theme (or the user, in the Site Editor) already
 *   has a template for that slug.
 *
 * Classic themes are untouched, and PHP overrides in yourtheme/sk-epaper/ keep
 * taking priority everywhere.
 *
 * @package SK_ePaper_Manager
 * @since   2.2.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Registers and serves block templates for ePapers.
 */
class SK_EPaper_Block_Templates {

    const NAMESPACE_PREFIX = 'sk-epaper-manager//';

    /**
     * Whether block template handling applies on this site.
     *
     * @return bool
     */
    public static function applies() {
        $applies = function_exists( 'wp_is_block_theme' ) && wp_is_block_theme();

        /**
         * Filter whether ePaper pages use block templates on a block theme.
         *
         * Return false to go back to the 2.1.x classic PHP templates.
         *
         * @since 2.2.0
         *
         * @param bool $applies Default decision.
         */
        return (bool) apply_filters( 'sk_epaper_use_block_templates', $applies );
    }

    /**
     * Slugs served, keyed to the body part they render.
     *
     * @return array slug => single|archive
     */
    public static function slugs() {
        return array(
            'single-epaper'            => 'single',
            'archive-epaper'           => 'archive',
            'taxonomy-epaper_edition'  => 'archive',
            'taxonomy-epaper_language' => 'archive',
        );
    }

    /**
     * Register templates with core (WordPress 6.7+).
     *
     * @return void
     */
    public static function register() {
        if ( ! function_exists( 'register_block_template' ) || ! self::applies() ) {
            return;
        }

        $titles = array(
            'single-epaper'            => __( 'Single ePaper', 'sk-epaper-manager' ),
            'archive-epaper'           => __( 'ePaper Archive', 'sk-epaper-manager' ),
            'taxonomy-epaper_edition'  => __( 'ePaper Edition Archive', 'sk-epaper-manager' ),
            'taxonomy-epaper_language' => __( 'ePaper Language Archive', 'sk-epaper-manager' ),
        );

        foreach ( self::slugs() as $slug => $type ) {
            $args = array(
                'title'       => $titles[ $slug ],
                'description' => __( 'Provided by SK ePaper Manager. A template with the same name in your theme takes priority.', 'sk-epaper-manager' ),
                'content'     => self::get_content( $type ),
            );

            if ( 'single' === $type ) {
                $args['post_types'] = array( 'epaper' );
            }

            register_block_template( self::NAMESPACE_PREFIX . $slug, $args );
        }
    }

    /**
     * Block markup for a template: theme header, ePaper body, theme footer.
     *
     * @param string $type single|archive.
     * @return string
     */
    public static function get_content( $type ) {
        $type = 'archive' === $type ? 'archive' : 'single';

        $content = '<!-- wp:template-part {"slug":"header","tagName":"header"} /-->' . "\n"
            . '<!-- wp:group {"tagName":"div","className":"sk-epaper-block-template sk-epaper-block-template-' . $type . '","layout":{"type":"default"}} -->' . "\n"
            . '<div class="wp-block-group sk-epaper-block-template sk-epaper-block-template-' . $type . '">'
            . '<!-- wp:sk/epaper-template {"type":"' . $type . '"} /-->'
            . '</div>' . "\n"
            . '<!-- /wp:group -->' . "\n"
            . '<!-- wp:template-part {"slug":"footer","tagName":"footer"} /-->';

        /**
         * Filter the block markup of the plugin's block theme templates.
         *
         * @since 2.2.0
         *
         * @param string $content Block markup.
         * @param string $type    single|archive.
         */
        return (string) apply_filters( 'sk_epaper_block_template_content', $content, $type );
    }

    /**
     * Decide the template for a block theme request.
     *
     * @param string $template Template WordPress resolved.
     * @param string $file     single-epaper.php|archive-epaper.php.
     * @return string
     */
    public static function template_include( $template, $file ) {
        // 6.7+: core has already resolved the theme's, the user's or our
        // registered template into the canvas. Leave it alone.
        if ( function_exists( 'register_block_template' ) ) {
            return $template;
        }

        $type  = 'archive-epaper.php' === $file ? 'archive' : 'single';
        $slugs = self::request_slugs( $type );

        // 5.9 - 6.6: a theme or user template for this view wins.
        if ( function_exists( 'get_block_templates' ) ) {
            $existing = get_block_templates( array( 'slug__in' => $slugs ), 'wp_template' );

            if ( ! empty( $existing ) ) {
                return $template;
            }
        }

        $canvas = ABSPATH . WPINC . '/template-canvas.php';

        if ( ! file_exists( $canvas ) ) {
            return SK_EPAPER_PATH . 'templates/' . $file;
        }

        // Core's own global for the block template canvas (wp-includes/template-canvas.php): it must keep this name.
        global $_wp_current_template_content; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

        $_wp_current_template_content = self::get_content( $type ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited, WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

        return $canvas;
    }

    /**
     * Specific template slugs that would apply to this request.
     *
     * @param string $type single|archive.
     * @return string[]
     */
    protected static function request_slugs( $type ) {
        if ( 'single' === $type ) {
            $slugs = array( 'single-epaper' );
            $post  = get_queried_object();

            if ( $post instanceof WP_Post ) {
                array_unshift( $slugs, 'single-epaper-' . $post->post_name );
            }

            return $slugs;
        }

        if ( is_tax() ) {
            $term = get_queried_object();

            if ( $term instanceof WP_Term ) {
                return array( 'taxonomy-' . $term->taxonomy . '-' . $term->slug, 'taxonomy-' . $term->taxonomy );
            }
        }

        return array( 'archive-epaper' );
    }

    /**
     * Render callback of the hidden sk/epaper-template block.
     *
     * @param array $attributes Block attributes.
     * @return string
     */
    public static function render_block( $attributes ) {
        $type = isset( $attributes['type'] ) && 'archive' === $attributes['type'] ? 'archive' : 'single';

        if ( 'single' === $type && ! is_singular( 'epaper' ) ) {
            return '';
        }

        if ( 'archive' === $type && ! ( is_post_type_archive( 'epaper' ) || is_tax( 'epaper_edition' ) || is_tax( 'epaper_language' ) ) ) {
            return '';
        }

        ob_start();
        SK_EPaper_CPT::load_part( $type . '-epaper-content.php' );

        return ob_get_clean();
    }
}
