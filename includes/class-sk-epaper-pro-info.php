<?php
/**
 * What the Pro add-on is, told in two places: a comparison on Getting Started
 * and one line under a large edition.
 *
 * Nothing here limits the free plugin, nothing shows to readers, and both are
 * gone once Pro is active. The line can be hidden for good.
 *
 * @package SK_ePaper_Manager
 * @since   2.4.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Free and Pro.
 */
class SK_EPaper_Pro_Info {

    /**
     * Pages from which an edition counts as a large one.
     */
    const LARGE_EDITION = 8;

    /**
     * Rows of the comparison: what, in the free plugin, in Pro, state of Pro.
     *
     * Only say what works today; anything else is 'planned'.
     *
     * @return array[]
     */
    protected static function get_rows() {
        return array(
            array( __( 'Editions, pages and cities', 'sk-epaper-manager' ), __( 'No limit, no watermark', 'sk-epaper-manager' ), '', 'same' ),
            array( __( 'Reader with zoom, full screen, and previous and next day', 'sk-epaper-manager' ), '', '', 'same' ),
            array( __( 'Archive with search and calendar, latest edition link', 'sk-epaper-manager' ), '', '', 'same' ),
            array( __( 'Sharing, headlines, view and share counts', 'sk-epaper-manager' ), '', '', 'same' ),
            array( __( 'Adding editions', 'sk-epaper-manager' ), __( 'One edition at a time', 'sk-epaper-manager' ), __( 'Bulk upload: a whole edition, or a week of editions, in one go', 'sk-epaper-manager' ), 'ready' ),
            array( __( 'One PDF with all pages', 'sk-epaper-manager' ), __( 'You save the pages as images first', 'sk-epaper-manager' ), __( 'Every page is made for you', 'sk-epaper-manager' ), 'planned' ),
            array( __( 'Sharing one story', 'sk-epaper-manager' ), __( 'Readers share the whole page', 'sk-epaper-manager' ), __( 'Readers cut out the story and share it', 'sk-epaper-manager' ), 'planned' ),
        );
    }

    /**
     * Comparison card on Getting Started.
     *
     * @return void
     */
    public static function render_card() {
        if ( defined( 'SKEP_VERSION' ) ) {
            return;
        }
        ?>
        <div class="sk-dashboard-card sk-feedback-card sk-early-access-card" id="sk-epaper-pro">
            <h2><span class="dashicons dashicons-star-filled"></span>
                <?php esc_html_e( 'Free and Pro', 'sk-epaper-manager' ); ?></h2>

            <p><?php esc_html_e( 'Pro is an add-on for people who publish often. It is in early access, not on sale yet. Everything you use today stays free.', 'sk-epaper-manager' ); ?></p>

            <table class="widefat striped sk-pro-table">
                <thead>
                    <tr>
                        <td></td>
                        <th scope="col"><?php esc_html_e( 'Free', 'sk-epaper-manager' ); ?></th>
                        <th scope="col"><?php esc_html_e( 'Pro', 'sk-epaper-manager' ); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ( self::get_rows() as $row ) : ?>
                        <tr>
                            <th scope="row"><?php echo esc_html( $row[0] ); ?></th>
                            <td data-label="<?php esc_attr_e( 'Free', 'sk-epaper-manager' ); ?>"><?php echo esc_html( '' !== $row[1] ? $row[1] : __( 'Yes', 'sk-epaper-manager' ) ); ?></td>
                            <td data-label="<?php esc_attr_e( 'Pro', 'sk-epaper-manager' ); ?>">
                                <?php if ( 'same' === $row[3] ) : ?>
                                    <?php esc_html_e( 'Same as free', 'sk-epaper-manager' ); ?>
                                <?php else : ?>
                                    <?php echo esc_html( $row[2] ); ?>
                                    <span class="sk-pro-state is-<?php echo esc_attr( $row[3] ); ?>"><?php 'ready' === $row[3] ? esc_html_e( 'Ready to try', 'sk-epaper-manager' ) : esc_html_e( 'Planned', 'sk-epaper-manager' ); ?></span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <p>
                <a class="button button-primary" href="<?php echo esc_url( SK_EPaper_Feedback::get_url( 'early_access' ) ); ?>" target="_blank" rel="noopener noreferrer">
                    <span class="dashicons dashicons-external" aria-hidden="true"></span>
                    <?php esc_html_e( 'Join Early Access', 'sk-epaper-manager' ); ?>
                    <span class="screen-reader-text"><?php esc_html_e( '(opens in a new tab)', 'sk-epaper-manager' ); ?></span>
                </a>
            </p>

            <p class="description">
                <?php esc_html_e( 'Opens a sign-up form on an external site. The plugin itself never sends any data.', 'sk-epaper-manager' ); ?>
            </p>
        </div>
        <?php
    }

    /**
     * One line under the pages of a saved large edition.
     *
     * Shares its "Hide this line" with the one in the multi-page PDF warning:
     * hiding either hides both. epaper-admin.js keeps this one out of the way
     * while that warning shows.
     *
     * @param int   $post_id  Edition ID.
     * @param int[] $page_ids Saved pages.
     * @return void
     */
    public static function render_large_edition_line( $post_id, $page_ids ) {
        if ( count( $page_ids ) < self::LARGE_EDITION || get_post_meta( $post_id, SK_EPaper_Demo::FLAG, true ) || ! SK_EPaper_PDF::shows_pro_line() ) {
            return;
        }
        ?>
        <p class="sk-large-edition-line sk-pro-line">
            <?php esc_html_e( 'Do you upload this many pages often? Bulk upload in Pro adds a whole edition, or a week of editions, in one go.', 'sk-epaper-manager' ); ?>
            <a href="<?php echo esc_url( admin_url( 'edit.php?post_type=epaper&page=sk-epaper-guide#sk-epaper-pro' ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'See Free and Pro', 'sk-epaper-manager' ); ?><span class="screen-reader-text"> <?php esc_html_e( '(opens in a new tab)', 'sk-epaper-manager' ); ?></span></a>
            <button type="button" class="button-link sk-pro-line-hide"><?php esc_html_e( 'Hide this line', 'sk-epaper-manager' ); ?></button>
        </p>
        <?php
    }
}
