<?php
/**
 * Getting Started guide and demo content importer.
 *
 * @package SK_ePaper_Manager
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$sk_epaper_demo_count = SK_EPaper_Demo::count();
$sk_epaper_has_real   = (int) wp_count_posts( 'epaper' )->publish > $sk_epaper_demo_count;

// phpcs:ignore WordPress.Security.NonceVerification.Recommended
$sk_epaper_notice = isset( $_GET['sk_demo_notice'] ) ? sanitize_text_field( wp_unslash( $_GET['sk_demo_notice'] ) ) : '';
?>

<div class="wrap sk-epaper-admin-wrap">
    <div class="sk-admin-header-flex">
        <div>
            <h1 class="wp-heading-inline">
                <span class="dashicons dashicons-welcome-learn-more sk-header-icon"></span>
                <?php esc_html_e( 'Getting Started', 'sk-epaper-manager' ); ?>
            </h1>
            <p class="description">
                <?php esc_html_e( 'Publish your first digital edition in a few minutes.', 'sk-epaper-manager' ); ?>
            </p>
        </div>
    </div>

    <?php if ( $sk_epaper_notice ) : ?>
        <?php
        list( $sk_epaper_notice_type, $sk_epaper_notice_count ) = array_pad( explode( ':', $sk_epaper_notice, 2 ), 2, '0' );
        ?>
        <div class="notice notice-success is-dismissible">
            <p>
                <?php if ( 'imported' === $sk_epaper_notice_type ) : ?>
                    <?php
                    printf(
                        /* translators: %d: Number of sample editions created */
                        esc_html( _n( '%d sample edition created. Open ePapers to see it.', '%d sample editions created. Open ePapers to see them.', absint( $sk_epaper_notice_count ), 'sk-epaper-manager' ) ),
                        absint( $sk_epaper_notice_count )
                    );
                    ?>
                <?php else : ?>
                    <?php
                    printf(
                        /* translators: %d: Number of sample editions removed */
                        esc_html( _n( '%d sample edition removed.', '%d sample editions removed.', absint( $sk_epaper_notice_count ), 'sk-epaper-manager' ) ),
                        absint( $sk_epaper_notice_count )
                    );
                    ?>
                <?php endif; ?>
            </p>
        </div>
    <?php endif; ?>

    <div class="sk-guide-grid">
        <div class="sk-guide-main">
            <div class="sk-dashboard-card">
                <h2><span class="dashicons dashicons-list-view"></span>
                    <?php esc_html_e( 'Publish an edition', 'sk-epaper-manager' ); ?></h2>

                <ol class="sk-guide-steps">
                    <li>
                        <strong><?php esc_html_e( 'Add the edition', 'sk-epaper-manager' ); ?></strong>
                        <p>
                            <?php
                            printf(
                                /* translators: %s: Link to the Add New ePaper screen */
                                esc_html__( 'Go to %s and give it a title, for example "City Edition - 12 September".', 'sk-epaper-manager' ),
                                '<a href="' . esc_url( admin_url( 'post-new.php?post_type=epaper' ) ) . '">' . esc_html__( 'ePapers &rarr; Add New', 'sk-epaper-manager' ) . '</a>'
                            );
                            ?>
                        </p>
                    </li>
                    <li>
                        <strong><?php esc_html_e( 'Upload the pages', 'sk-epaper-manager' ); ?></strong>
                        <p><?php esc_html_e( 'In "ePaper Details & Pages", click Add ePaper Pages and select the images or PDFs for that day. Drag them to set the order.', 'sk-epaper-manager' ); ?></p>
                    </li>
                    <li>
                        <strong><?php esc_html_e( 'Name the pages (optional)', 'sk-epaper-manager' ); ?></strong>
                        <p><?php esc_html_e( 'Type a label under each page - Front Page, City, Sports - and readers see those names in the page rail.', 'sk-epaper-manager' ); ?></p>
                    </li>
                    <li>
                        <strong><?php esc_html_e( 'Set the publication date, Edition and Language', 'sk-epaper-manager' ); ?></strong>
                        <p><?php esc_html_e( 'The date drives the archive date filter. Edition and Language become the badges and filters readers use.', 'sk-epaper-manager' ); ?></p>
                    </li>
                    <li>
                        <strong><?php esc_html_e( 'Publish', 'sk-epaper-manager' ); ?></strong>
                        <p>
                            <?php
                            printf(
                                /* translators: %s: Link to the ePaper archive */
                                esc_html__( 'The edition appears on your archive at %s.', 'sk-epaper-manager' ),
                                '<a href="' . esc_url( get_post_type_archive_link( 'epaper' ) ) . '" target="_blank" rel="noopener">' . esc_html( get_post_type_archive_link( 'epaper' ) ) . '</a>'
                            );
                            ?>
                        </p>
                    </li>
                </ol>
            </div>

            <div class="sk-dashboard-card" id="sk-epaper-pdf">
                <h2><span class="dashicons dashicons-media-document"></span>
                    <?php esc_html_e( 'If your paper is one PDF with many pages', 'sk-epaper-manager' ); ?></h2>

                <p><?php esc_html_e( 'Each file you add becomes one page of the edition. So turn the PDF into one image per page first:', 'sk-epaper-manager' ); ?></p>

                <ol class="sk-guide-steps">
                    <li>
                        <strong><?php esc_html_e( 'Save the pages as JPG images', 'sk-epaper-manager' ); ?></strong>
                        <p><?php esc_html_e( 'Export JPG instead of PDF from the program you design the paper in, or put the PDF through any PDF to JPG converter. Choose about 2000 pixels wide (roughly 200 dpi), so small text stays readable when readers zoom in.', 'sk-epaper-manager' ); ?></p>
                    </li>
                    <li>
                        <strong><?php esc_html_e( 'Number the files', 'sk-epaper-manager' ); ?></strong>
                        <p><?php esc_html_e( 'For example 01.jpg, 02.jpg, 03.jpg. It makes checking the order easy.', 'sk-epaper-manager' ); ?></p>
                    </li>
                    <li>
                        <strong><?php esc_html_e( 'Add them all at once', 'sk-epaper-manager' ); ?></strong>
                        <p><?php esc_html_e( 'Click Add ePaper Pages, drop all the images in the window together and add them. Drag any page that is out of order.', 'sk-epaper-manager' ); ?></p>
                    </li>
                </ol>
            </div>

            <div class="sk-dashboard-card" id="sk-epaper-latest">
                <h2><span class="dashicons dashicons-admin-links"></span>
                    <?php esc_html_e( "Let readers open today's paper in one tap", 'sk-epaper-manager' ); ?></h2>

                <p><?php esc_html_e( 'This link always opens your newest edition. Readers do not see it on your site until you add it, and you only need to do that once:', 'sk-epaper-manager' ); ?></p>
                <p><span class="sk-guide-copy"><code id="sk-guide-latest"><?php echo esc_html( SK_EPaper_Latest::get_url() ); ?></code> <button type="button" class="button button-small sk-copy-btn" data-target="#sk-guide-latest" data-copies="link"><?php esc_html_e( 'Copy Link', 'sk-epaper-manager' ); ?></button></span></p>

                <ul class="sk-guide-steps">
                    <li>
                        <strong><?php esc_html_e( 'In your site menu', 'sk-epaper-manager' ); ?></strong>
                        <p>
                            <?php if ( function_exists( 'wp_is_block_theme' ) && wp_is_block_theme() ) : ?>
                                <?php
                                printf(
                                    /* translators: %s: Link to the Site Editor */
                                    esc_html__( 'Open %s, click your menu, add a Custom Link, paste the link and name it, for example "Today\'s ePaper".', 'sk-epaper-manager' ),
                                    '<a href="' . esc_url( admin_url( 'site-editor.php' ) ) . '">' . esc_html__( 'Appearance &rarr; Editor', 'sk-epaper-manager' ) . '</a>'
                                );
                                ?>
                            <?php else : ?>
                                <?php
                                printf(
                                    /* translators: %s: Link to the Menus screen */
                                    esc_html__( 'Open %s, choose Custom Links, paste the link, name it, for example "Today\'s ePaper", then add it and save the menu.', 'sk-epaper-manager' ),
                                    '<a href="' . esc_url( admin_url( 'nav-menus.php' ) ) . '">' . esc_html__( 'Appearance &rarr; Menus', 'sk-epaper-manager' ) . '</a>'
                                );
                                ?>
                            <?php endif; ?>
                        </p>
                    </li>
                    <li>
                        <strong><?php esc_html_e( 'The paper itself on your homepage', 'sk-epaper-manager' ); ?></strong>
                        <p><?php esc_html_e( 'Edit your homepage and add this shortcode, or add the ePaper Viewer block and choose "Always the newest edition". The new paper appears there when you publish it.', 'sk-epaper-manager' ); ?></p>
                        <span class="sk-guide-copy"><code id="sk-guide-embed">[sk_epaper id="latest"]</code> <button type="button" class="button button-small sk-copy-btn" data-target="#sk-guide-embed"><?php esc_html_e( 'Copy Shortcode', 'sk-epaper-manager' ); ?></button></span>
                    </li>
                    <li>
                        <strong><?php esc_html_e( 'A button on any page', 'sk-epaper-manager' ); ?></strong>
                        <p><?php esc_html_e( 'Change the text to whatever you like.', 'sk-epaper-manager' ); ?></p>
                        <span class="sk-guide-copy"><code id="sk-guide-button">[sk_epaper_latest_button text="<?php esc_html_e( "Read today's ePaper", 'sk-epaper-manager' ); ?>"]</code> <button type="button" class="button button-small sk-copy-btn" data-target="#sk-guide-button"><?php esc_html_e( 'Copy Shortcode', 'sk-epaper-manager' ); ?></button></span>
                    </li>
                    <li>
                        <strong><?php esc_html_e( 'WhatsApp and printed QR codes', 'sk-epaper-manager' ); ?></strong>
                        <p><?php esc_html_e( 'Paste the link in your group or channel description, or turn it into a QR code with any free QR code maker and print it. The code keeps working because the link never changes.', 'sk-epaper-manager' ); ?></p>
                    </li>
                </ul>

                <p class="description">
                    <?php
                    printf(
                        /* translators: %s: Link to the shortcode helper screen */
                        esc_html__( 'Links for one city or language are on the %s screen. If you use a page cache and the homepage shows an old edition, clear the cache after publishing.', 'sk-epaper-manager' ),
                        '<a href="' . esc_url( admin_url( 'edit.php?post_type=epaper&page=sk-epaper-shortcodes' ) ) . '">' . esc_html__( 'Shortcodes & Helper', 'sk-epaper-manager' ) . '</a>'
                    );
                    ?>
                </p>
            </div>

            <div class="sk-dashboard-card">
                <h2><span class="dashicons dashicons-chart-bar"></span>
                    <?php esc_html_e( 'How view counts work', 'sk-epaper-manager' ); ?></h2>

                <ul class="sk-guide-list">
                    <li><?php esc_html_e( 'A view is counted when a reader opens an edition, not when it appears in the archive list.', 'sk-epaper-manager' ); ?></li>
                    <li><?php esc_html_e( 'The same reader opening the same edition again within 24 hours counts once. Refreshing does not inflate the number.', 'sk-epaper-manager' ); ?></li>
                    <li><?php esc_html_e( 'Search engine crawlers and other known bots are ignored.', 'sk-epaper-manager' ); ?></li>
                    <li><?php esc_html_e( 'Counting happens through a small background request, so it keeps working on sites with full page caching.', 'sk-epaper-manager' ); ?></li>
                    <li><?php esc_html_e( 'Counts are per edition, not per page. Turning pages inside an edition does not add views.', 'sk-epaper-manager' ); ?></li>
                </ul>

                <p class="description">
                    <?php esc_html_e( 'Numbers can look lower than other analytics tools because those often count every request, including repeats and bots.', 'sk-epaper-manager' ); ?>
                </p>
            </div>

            <div class="sk-dashboard-card">
                <h2><span class="dashicons dashicons-shortcode"></span>
                    <?php esc_html_e( 'Show ePapers anywhere', 'sk-epaper-manager' ); ?></h2>

                <table class="widefat striped sk-guide-table">
                    <tbody>
                        <tr>
                            <td><code>[sk_epaper id="123"]</code></td>
                            <td><?php esc_html_e( 'One edition with the full reader.', 'sk-epaper-manager' ); ?></td>
                        </tr>
                        <tr>
                            <td><code>[sk_epaper id="latest"]</code></td>
                            <td><?php esc_html_e( 'Always the newest edition.', 'sk-epaper-manager' ); ?></td>
                        </tr>
                        <tr>
                            <td><code>[sk_epaper_archive count="6"]</code></td>
                            <td><?php esc_html_e( 'A grid of the latest editions.', 'sk-epaper-manager' ); ?></td>
                        </tr>
                        <tr>
                            <td><code>[sk_epaper_archive edition="city-edition"]</code></td>
                            <td><?php esc_html_e( 'Only one city or edition.', 'sk-epaper-manager' ); ?></td>
                        </tr>
                    </tbody>
                </table>

                <p class="description">
                    <?php
                    printf(
                        /* translators: %s: Link to the shortcode helper screen */
                        esc_html__( 'In the block editor, search for "ePaper" to add the same thing as a block. More options on the %s screen.', 'sk-epaper-manager' ),
                        '<a href="' . esc_url( admin_url( 'edit.php?post_type=epaper&page=sk-epaper-shortcodes' ) ) . '">' . esc_html__( 'Shortcodes & Helper', 'sk-epaper-manager' ) . '</a>'
                    );
                    ?>
                </p>
            </div>
        </div>

        <div class="sk-guide-side">
            <div class="sk-dashboard-card">
                <h2><span class="dashicons dashicons-download"></span>
                    <?php esc_html_e( 'Sample content', 'sk-epaper-manager' ); ?></h2>

                <p><?php esc_html_e( 'Not ready to upload a real edition yet? Create three sample editions with six labelled pages each, so you can try the reader, the filters and the settings straight away.', 'sk-epaper-manager' ); ?></p>

                <?php if ( $sk_epaper_demo_count ) : ?>
                    <p class="sk-guide-status">
                        <span class="dashicons dashicons-yes-alt"></span>
                        <?php
                        printf(
                            /* translators: %d: Number of sample editions installed */
                            esc_html( _n( '%d sample edition installed.', '%d sample editions installed.', $sk_epaper_demo_count, 'sk-epaper-manager' ) ),
                            absint( $sk_epaper_demo_count )
                        );
                        ?>
                    </p>
                <?php endif; ?>

                <form method="post" action="">
                    <?php wp_nonce_field( 'sk_epaper_demo' ); ?>

                    <?php if ( ! $sk_epaper_demo_count ) : ?>
                        <button type="submit" name="sk_epaper_demo_action" value="import" class="button button-primary">
                            <span class="dashicons dashicons-database-import"></span>
                            <?php esc_html_e( 'Import sample editions', 'sk-epaper-manager' ); ?>
                        </button>
                    <?php else : ?>
                        <button type="submit" name="sk_epaper_demo_action" value="remove" class="button">
                            <span class="dashicons dashicons-trash"></span>
                            <?php esc_html_e( 'Remove sample content', 'sk-epaper-manager' ); ?>
                        </button>
                    <?php endif; ?>
                </form>

                <p class="description">
                    <?php esc_html_e( 'Sample pages are drawn on your own server, nothing is downloaded. Removing them deletes only the sample editions and their images - your own editions are never touched.', 'sk-epaper-manager' ); ?>
                </p>
            </div>

            <div class="sk-dashboard-card sk-feedback-card">
                <h2><span class="dashicons dashicons-lightbulb"></span>
                    <?php esc_html_e( 'Request a Feature', 'sk-epaper-manager' ); ?></h2>

                <p><?php esc_html_e( 'Missing something your newsroom needs? Tell us what would make your ePaper workflow easier. Every request is read, and the most asked-for ideas get built first.', 'sk-epaper-manager' ); ?></p>

                <p>
                    <a class="button" href="<?php echo esc_url( SK_EPaper_Feedback::get_url( 'feature_request' ) ); ?>" target="_blank" rel="noopener noreferrer">
                        <span class="dashicons dashicons-external" aria-hidden="true"></span>
                        <?php esc_html_e( 'Request a Feature', 'sk-epaper-manager' ); ?>
                        <span class="screen-reader-text"><?php esc_html_e( '(opens in a new tab)', 'sk-epaper-manager' ); ?></span>
                    </a>
                </p>
            </div>

            <?php if ( ! defined( 'SKEP_VERSION' ) ) : // Nothing to offer once Pro is active. ?>
            <div class="sk-dashboard-card sk-feedback-card sk-early-access-card">
                <h2><span class="dashicons dashicons-star-filled"></span>
                    <?php esc_html_e( 'Early Access to Pro', 'sk-epaper-manager' ); ?></h2>

                <p><?php esc_html_e( 'A Pro add-on for people who publish often. Everything you use today stays free.', 'sk-epaper-manager' ); ?></p>

                <p><strong><?php esc_html_e( 'Ready to try', 'sk-epaper-manager' ); ?></strong></p>
                <ul class="sk-guide-list">
                    <li><?php esc_html_e( 'Bulk upload: a whole edition, or a week of editions, in one go', 'sk-epaper-manager' ); ?></li>
                </ul>

                <p><strong><?php esc_html_e( 'Planned', 'sk-epaper-manager' ); ?></strong></p>
                <ul class="sk-guide-list">
                    <li><?php esc_html_e( 'PDF to pages: add one PDF and every page is made for you', 'sk-epaper-manager' ); ?></li>
                    <li><?php esc_html_e( 'Clip and share: readers cut out one story and share it', 'sk-epaper-manager' ); ?></li>
                </ul>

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
            <?php endif; ?>

            <div class="sk-dashboard-card">
                <h2><span class="dashicons dashicons-admin-settings"></span>
                    <?php esc_html_e( 'Worth setting up', 'sk-epaper-manager' ); ?></h2>

                <ul class="sk-guide-list">
                    <li><?php esc_html_e( 'PDF Rendering: choose "Page images" so PDF editions zoom, print and swipe like image editions.', 'sk-epaper-manager' ); ?></li>
                    <li><?php esc_html_e( 'Content Width: match your theme so the reader lines up with the rest of your site.', 'sk-epaper-manager' ); ?></li>
                    <li><?php esc_html_e( 'Brand colour: used for the arrows, the active page and pagination.', 'sk-epaper-manager' ); ?></li>
                </ul>

                <p>
                    <a class="button" href="<?php echo esc_url( admin_url( 'edit.php?post_type=epaper&page=sk-epaper-settings' ) ); ?>">
                        <?php esc_html_e( 'Open Settings', 'sk-epaper-manager' ); ?>
                    </a>
                </p>
            </div>
        </div>
    </div>
</div>
