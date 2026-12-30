<?php
/**
 * [bizr_google_place] shortcode.
 *
 * Attributes (defaults unchanged since 1.0): style, place_id, place_info,
 * max_rows, min_rating, padding_top, padding_bottom, bg_color.
 * Added in 1.6.0: sort, hide_empty, columns, lines, write_review, show_date,
 * autoplay, accent_color, card_color, text_color, radius.
 *
 * @package BizReview
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

add_shortcode( 'bizr_google_place', 'bizreview_google_place_shortcode' );

/**
 * Shortcode callback.
 *
 * @param array|string $atts Shortcode attributes.
 * @return string
 */
function bizreview_google_place_shortcode( $atts ) {
	return bizreview_render_google_reviews( is_array( $atts ) ? $atts : array() );
}
