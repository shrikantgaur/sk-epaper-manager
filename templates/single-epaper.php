<?php
/**
 * Single ePaper reader.
 *
 * Themes may override this file by copying it to:
 *   yourtheme/sk-epaper/single-epaper.php
 *
 * The viewer itself is rendered by SK_EPaper_Renderer so the shortcode and this
 * template can never drift apart.
 *
 * @package SK_ePaper_Manager
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

wp_enqueue_style( 'dashicons' );

get_header();

// The reader body lives in templates/parts/ so block themes can render the
// exact same markup between their own header and footer template parts.
SK_EPaper_CPT::load_part( 'single-epaper-content.php' );

get_footer();
