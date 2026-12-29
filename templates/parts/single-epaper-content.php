<?php
/**
 * Single ePaper body: the reader plus "More Editions".
 *
 * Shared by templates/single-epaper.php (classic themes) and the block theme
 * template (SK_EPaper_Block_Templates). Themes may override it by copying it to:
 *   yourtheme/sk-epaper/parts/single-epaper-content.php
 *
 * @package SK_ePaper_Manager
 * @since   2.2.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$sk_epaper_post_id = is_singular( 'epaper' ) ? get_queried_object_id() : get_the_ID();
?>
<div id="primary" class="content-area epaper-single-area">
    <main id="main" class="site-main" role="main">
        <?php
        // View counting happens through the REST beacon in assets/epaper-script.js
        // (with a noscript pixel fallback), so it keeps working behind page caching.
        echo SK_EPaper_Renderer::render_viewer( $sk_epaper_post_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        echo SK_EPaper_Headlines::render( $sk_epaper_post_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in render().
        echo SK_EPaper_Renderer::render_related( $sk_epaper_post_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        ?>
    </main>
</div>
