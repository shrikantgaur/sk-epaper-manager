<?php
/**
 * Headlines box: the day's main headlines and a short summary, typed on the
 * edition screen.
 *
 * An edition made of page images has no text of its own. These few lines give
 * search engines, screen readers and a WhatsApp message something to read.
 *
 * @package SK_ePaper_Manager
 * @since   2.4.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Headlines and summary of an edition.
 */
class SK_EPaper_Headlines {

    const META_HEADLINES = 'sk_epaper_headlines';
    const META_SUMMARY   = 'sk_epaper_summary';

    const MAX_HEADLINES   = 10;
    const HEADLINE_LENGTH = 200;
    const SUMMARY_LENGTH  = 500;

    /**
     * How many headlines go into a share message.
     */
    const SHARED = 3;

    /**
     * Headlines of an edition.
     *
     * @param int $post_id ePaper post ID.
     * @return string[] Plain text.
     */
    public static function get_headlines( $post_id ) {
        // Stored as plain lines, not an array: the archive search looks into this
        // value, and a serialized array also "contains" its own lengths.
        return array_values( array_filter( explode( "\n", (string) get_post_meta( $post_id, self::META_HEADLINES, true ) ), 'strlen' ) );
    }

    /**
     * Summary of an edition.
     *
     * @param int $post_id ePaper post ID.
     * @return string Plain text.
     */
    public static function get_summary( $post_id ) {
        return (string) get_post_meta( $post_id, self::META_SUMMARY, true );
    }

    /* ---------------------------------------------------------------------
       Edition screen
    --------------------------------------------------------------------- */

    /**
     * Register the box.
     *
     * @return void
     */
    public static function add_meta_box() {
        add_meta_box(
            'sk_epaper_headlines_box',
            __( 'Main Headlines (optional)', 'sk-epaper-manager' ),
            array( __CLASS__, 'render_meta_box' ),
            'epaper',
            'normal',
            'default'
        );
    }

    /**
     * Print the box. Saved by save(), behind the pages box's nonce.
     *
     * @param WP_Post $post Edition being edited.
     * @return void
     */
    public static function render_meta_box( $post ) {
        ?>
        <p><?php esc_html_e( 'Shown as text below the reader, so that Google and screen readers can read it too. Readers can also search the archive by these words.', 'sk-epaper-manager' ); ?></p>
        <p>
            <label for="sk_epaper_headlines"><strong><?php esc_html_e( 'Headlines, one on each line', 'sk-epaper-manager' ); ?></strong></label>
            <textarea class="widefat" rows="5" dir="auto" id="sk_epaper_headlines" name="sk_epaper_headlines" aria-describedby="sk_epaper_headlines_help"><?php echo esc_textarea( implode( "\n", self::get_headlines( $post->ID ) ) ); ?></textarea>
            <span class="description" id="sk_epaper_headlines_help">
                <?php
                /* translators: %s: Highest number of headlines */
                echo esc_html( sprintf( __( 'About 5 is enough, %s at most.', 'sk-epaper-manager' ), number_format_i18n( self::MAX_HEADLINES ) ) );

                if ( self::is_shared() ) {
                    /* translators: %s: Number of headlines */
                    echo ' ' . esc_html( sprintf( __( 'The first %s are added when a reader shares on WhatsApp.', 'sk-epaper-manager' ), number_format_i18n( self::SHARED ) ) );
                }
                ?>
            </span>
        </p>
        <p>
            <label for="sk_epaper_summary"><strong><?php esc_html_e( 'Summary, one or two lines', 'sk-epaper-manager' ); ?></strong></label>
            <textarea class="widefat" rows="2" dir="auto" maxlength="<?php echo esc_attr( self::SUMMARY_LENGTH ); ?>" id="sk_epaper_summary" name="sk_epaper_summary"><?php echo esc_textarea( self::get_summary( $post->ID ) ); ?></textarea>
        </p>
        <?php
    }

    /**
     * Split typed or pasted text into headlines.
     *
     * @param string $text One headline per line.
     * @return string[]
     */
    public static function parse( $text ) {
        $headlines = array();

        foreach ( preg_split( '/\R/u', sanitize_textarea_field( $text ) ) as $line ) {
            // Pasted lists bring their bullets or numbers along.
            $line = trim( preg_replace( '/^\s*(?:[•●▪◦*\-–—]+|\d{1,2}[.)])\s+/u', '', $line ) );

            if ( '' !== $line ) {
                $headlines[] = mb_substr( $line, 0, self::HEADLINE_LENGTH );
            }
        }

        return array_slice( $headlines, 0, self::MAX_HEADLINES );
    }

    /**
     * Save the box. Runs on sk_epaper_save_meta, after the nonce and the
     * user's right to edit this edition were checked.
     *
     * @param int $post_id Edition ID.
     * @return void
     */
    public static function save( $post_id ) {
        // phpcs:disable WordPress.Security.NonceVerification.Missing -- verified in SK_EPaper_Admin::save_image_meta().
        if ( isset( $_POST['sk_epaper_headlines'] ) && is_string( $_POST['sk_epaper_headlines'] ) ) {
            self::store_headlines( $post_id, sanitize_textarea_field( wp_unslash( $_POST['sk_epaper_headlines'] ) ) );
        }

        if ( isset( $_POST['sk_epaper_summary'] ) && is_string( $_POST['sk_epaper_summary'] ) ) {
            self::store_summary( $post_id, sanitize_textarea_field( wp_unslash( $_POST['sk_epaper_summary'] ) ) );
        }
        // phpcs:enable
    }

    /**
     * Clean and store the headlines.
     *
     * @since 2.5.0
     *
     * @param int    $post_id Edition ID.
     * @param string $text    One headline per line, unslashed.
     * @return void
     */
    public static function store_headlines( $post_id, $text ) {
        self::store( $post_id, self::META_HEADLINES, implode( "\n", self::parse( $text ) ) );
    }

    /**
     * Clean and store the summary.
     *
     * @since 2.5.0
     *
     * @param int    $post_id Edition ID.
     * @param string $text    Summary, unslashed.
     * @return void
     */
    public static function store_summary( $post_id, $text ) {
        $summary = trim( preg_replace( '/\s+/u', ' ', sanitize_textarea_field( $text ) ) );

        self::store( $post_id, self::META_SUMMARY, mb_substr( $summary, 0, self::SUMMARY_LENGTH ) );
    }

    /**
     * Store a value, or remove it when emptied.
     *
     * @param int    $post_id Edition ID.
     * @param string $key     Meta key.
     * @param string $value   Clean value.
     * @return void
     */
    protected static function store( $post_id, $key, $value ) {
        if ( '' !== $value ) {
            // update_post_meta() strips slashes.
            update_post_meta( $post_id, $key, wp_slash( $value ) );
        } else {
            delete_post_meta( $post_id, $key );
        }
    }

    /* ---------------------------------------------------------------------
       Public page
    --------------------------------------------------------------------- */

    /**
     * Headlines and summary below the reader.
     *
     * @param int $post_id ePaper post ID.
     * @return string
     */
    public static function render( $post_id ) {
        $headlines = self::get_headlines( $post_id );
        $summary   = self::get_summary( $post_id );

        if ( ( ! $headlines && '' === $summary ) || post_password_required( $post_id ) ) {
            return '';
        }

        $html = '<section class="epaper-headlines"><h2>' . esc_html__( 'In this edition', 'sk-epaper-manager' ) . '</h2>';

        if ( '' !== $summary ) {
            $html .= '<p dir="auto">' . esc_html( $summary ) . '</p>';
        }

        if ( $headlines ) {
            $html .= '<ul>';

            foreach ( $headlines as $headline ) {
                $html .= '<li dir="auto">' . esc_html( $headline ) . '</li>';
            }

            $html .= '</ul>';
        }

        return $html . '</section>';
    }

    /**
     * One line describing the edition, for link previews.
     *
     * @param int $post_id ePaper post ID.
     * @return string Plain text, or ''.
     */
    public static function get_description( $post_id ) {
        if ( post_password_required( $post_id ) ) {
            return '';
        }

        $summary = self::get_summary( $post_id );

        return '' !== $summary ? $summary : implode( ' • ', array_slice( self::get_headlines( $post_id ), 0, self::SHARED ) );
    }

    /**
     * Whether headlines go into share messages.
     *
     * @return bool
     */
    protected static function is_shared() {
        return SK_EPaper_Share::is_enabled() && (bool) SK_EPaper_Settings::get( 'share_headlines' );
    }

    /**
     * Headlines for a share message, as an attribute the reader script adds to
     * WhatsApp and the phone's own share menu. X and Facebook get none: X has
     * a length limit and Facebook takes only the link.
     *
     * @param int $post_id ePaper post ID.
     * @return string ' data-headlines="..."', or ''.
     */
    public static function get_share_attribute( $post_id ) {
        $headlines = self::is_shared() && ! post_password_required( $post_id ) ? array_slice( self::get_headlines( $post_id ), 0, self::SHARED ) : array();

        return $headlines ? ' data-headlines="' . esc_attr( '• ' . implode( "\n• ", $headlines ) ) . '"' : '';
    }
}
