<?php
/**
 * One-time "what is new" notice after an update.
 *
 * Sites that update see it once, on the Plugins screen and on the plugin's own
 * screens only. New installs never see it: Getting Started covers them.
 *
 * @package SK_ePaper_Manager
 * @since   2.3.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * The 2.4 notice.
 */
class SK_EPaper_Whats_New {

    const OPTION   = 'sk_epaper_whats_new_v240';
    const PREVIOUS = 'sk_epaper_whats_new_v230';
    const ACTION = 'sk_epaper_whats_new';

    /**
     * Address of a how-to section on Getting Started.
     *
     * @param string $section latest|headlines.
     * @return string
     */
    public static function get_guide_url( $section = 'latest' ) {
        return admin_url( 'edit.php?post_type=epaper&page=sk-epaper-guide#sk-epaper-' . sanitize_key( $section ) );
    }

    /**
     * Decide, once, whether this site should be told.
     *
     * A stored schema version means the plugin was here before this release.
     * Runs before migrations, which stamp that version on a new install.
     *
     * 'pending-link' is for sites that never saw or closed the 2.3 notice, for
     * example because they came straight from an older version: they are told
     * about the latest edition link too.
     *
     * @return void
     */
    public static function maybe_queue() {
        if ( false !== get_option( self::OPTION, false ) ) {
            return;
        }

        $existing = false !== get_option( 'sk_epaper_db_version', false );

        if ( ! $existing ) {
            add_option( self::OPTION, 'seen' );
            return;
        }

        add_option( self::OPTION, 'seen' === get_option( self::PREVIOUS, '' ) ? 'pending' : 'pending-link' );
    }

    /**
     * Whether the notice shows on this request.
     *
     * @return bool
     */
    public static function should_show() {
        if ( ! in_array( get_option( self::OPTION, '' ), array( 'pending', 'pending-link' ), true ) || ! current_user_can( 'manage_options' ) ) {
            return false;
        }

        // The 2.1 share notice asks a question, so it goes first.
        if ( ! function_exists( 'get_current_screen' ) || SK_EPaper_Share::notice_should_show() ) {
            return false;
        }

        $screen = get_current_screen();

        if ( ! $screen || 'dashboard' === $screen->id ) {
            return false;
        }

        return 'plugins' === $screen->id || SK_EPaper_Feedback::is_allowed_screen();
    }

    /**
     * Never show the review notice on the same screen.
     *
     * @param bool $show Whether the review notice would show.
     * @return bool
     */
    public static function suppress_review_notice( $show ) {
        return $show && ! self::should_show();
    }

    /**
     * Notice script and styles.
     *
     * @return void
     */
    public static function enqueue_assets() {
        if ( ! self::should_show() ) {
            return;
        }

        wp_enqueue_script(
            SK_EPAPER_PREFIX . 'notice',
            SK_EPAPER_URL . 'assets/admin/epaper-notice.js',
            array( 'wp-a11y' ),
            SK_EPAPER_VERSION,
            true
        );

        wp_localize_script(
            SK_EPAPER_PREFIX . 'notice',
            'sk_epaper_whats_new',
            array(
                'ajax_url' => admin_url( 'admin-ajax.php' ),
                'action'   => self::ACTION,
                'nonce'    => wp_create_nonce( self::ACTION ),
                'copied'   => __( 'Copied!', 'sk-epaper-manager' ),
            )
        );
    }

    /**
     * AJAX: the notice was dismissed.
     *
     * @return void
     */
    public static function ajax_dismiss() {
        check_ajax_referer( self::ACTION, 'nonce' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => __( 'Permission denied.', 'sk-epaper-manager' ) ), 403 );
        }

        update_option( self::OPTION, 'seen' );
        wp_send_json_success();
    }

    /**
     * Plain link: dismiss, then stay here or open the how-to guide.
     *
     * @return void
     */
    public static function handle_link() {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- verified below.
        if ( ! isset( $_GET[ self::ACTION ] ) || ! current_user_can( 'manage_options' ) ) {
            return;
        }

        check_admin_referer( self::ACTION );

        $choice = sanitize_key( wp_unslash( $_GET[ self::ACTION ] ) );

        update_option( self::OPTION, 'seen' );

        wp_safe_redirect( 'guide' === $choice ? self::get_guide_url( 'headlines' ) : remove_query_arg( array( self::ACTION, '_wpnonce' ) ) );
        exit;
    }

    /**
     * Print the notice.
     *
     * @return void
     */
    public static function render_notice() {
        if ( ! self::should_show() ) {
            return;
        }

        $guide_url   = wp_nonce_url( add_query_arg( self::ACTION, 'guide' ), self::ACTION );
        $dismiss_url = wp_nonce_url( add_query_arg( self::ACTION, 'dismiss' ), self::ACTION );
        ?>
        <div class="notice notice-info is-dismissible sk-epaper-share-notice" id="sk-epaper-whats-new" role="region" aria-labelledby="sk-epaper-whats-new-title">
            <p class="sk-review-notice-title" id="sk-epaper-whats-new-title">
                <strong><?php esc_html_e( 'New in SK ePaper Manager 2.4', 'sk-epaper-manager' ); ?></strong>
            </p>
            <p>
                <strong><?php esc_html_e( 'Your readers already have:', 'sk-epaper-manager' ); ?></strong>
                <?php esc_html_e( 'full screen reading, links to the previous and next day and to other cities, and a calendar on the archive page.', 'sk-epaper-manager' ); ?>
                <a href="<?php echo esc_url( admin_url( 'edit.php?post_type=epaper&page=sk-epaper-settings' ) ); ?>"><?php esc_html_e( 'Each one can be switched off in Settings.', 'sk-epaper-manager' ); ?></a>
            </p>
            <p>
                <strong><?php esc_html_e( 'New for you: the Main Headlines box.', 'sk-epaper-manager' ); ?></strong>
                <?php esc_html_e( 'Type the main headlines when you add an edition. Google can read them, and they go into WhatsApp messages.', 'sk-epaper-manager' ); ?>
            </p>
            <?php if ( 'pending-link' === get_option( self::OPTION, '' ) ) : ?>
                <p>
                    <strong><?php esc_html_e( 'One link that always opens your newest edition.', 'sk-epaper-manager' ); ?></strong>
                    <?php esc_html_e( 'Add it once to your menu, homepage, WhatsApp group or a printed QR code:', 'sk-epaper-manager' ); ?>
                    <br>
                    <code id="sk-epaper-whats-new-link"><?php echo esc_html( SK_EPaper_Latest::get_url() ); ?></code>
                    <button type="button" class="button button-small" data-sk-copy="sk-epaper-whats-new-link"><?php esc_html_e( 'Copy Link', 'sk-epaper-manager' ); ?></button>
                </p>
            <?php endif; ?>
            <p class="sk-review-notice-actions">
                <a class="button button-primary" href="<?php echo esc_url( $guide_url ); ?>"><?php esc_html_e( 'Show me how to use headlines', 'sk-epaper-manager' ); ?></a>
                <a class="button-link sk-review-secondary" data-sk-dismiss href="<?php echo esc_url( $dismiss_url ); ?>"><?php esc_html_e( 'Dismiss', 'sk-epaper-manager' ); ?></a>
            </p>
        </div>
        <?php
    }
}
