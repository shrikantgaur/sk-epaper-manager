<?php
/**
 * ePaper archive, City Edition and Language listings.
 *
 * Themes may override this file by copying it to:
 *   yourtheme/sk-epaper/archive-epaper.php
 *
 * @package SK_ePaper_Manager
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

get_header();

// The archive body lives in templates/parts/ so block themes can render the
// exact same markup between their own header and footer template parts.
SK_EPaper_CPT::load_part( 'archive-epaper-content.php' );

get_footer();
