<?php
/**
 * Block registration: "Google Reviews (BizReview)".
 *
 * Dynamic block rendered by the same code as the [bizr_google_place]
 * shortcode. The editor script uses the global wp.* packages, so there is no
 * build step.
 *
 * @package BizReview
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Register the block and its editor assets.
 *
 * @return void
 */
function bizreview_register_blocks() {
	if ( ! function_exists( 'register_block_type' ) ) {
		return;
	}

	$dir = BIZREVIEW_DIR_PATH . 'view/blocks/google-reviews/';
	$url = BIZREVIEW_DIR_URL . 'view/blocks/google-reviews/';

	bizreview_register_frontend_assets();
	wp_register_script(
		'bizreview-block-editor',
		$url . 'index.js',
		array( 'wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-i18n', 'wp-server-side-render' ),
		BIZREVIEW_VERSION,
		true
	);
	wp_register_style( 'bizreview-block-editor', $url . 'editor.css', array( 'bizreview-modern', 'bizreview-main', 'owl-default' ), BIZREVIEW_VERSION );
	wp_set_script_translations( 'bizreview-block-editor', 'bizreview' );

	register_block_type(
		$dir,
		array( 'render_callback' => 'bizreview_render_block' )
	);
}
add_action( 'init', 'bizreview_register_blocks' );

/**
 * Data the editor script needs.
 *
 * @return void
 */
function bizreview_block_editor_data() {
	wp_add_inline_script(
		'bizreview-block-editor',
		'window.bizreviewBlock = ' . wp_json_encode(
			array(
				'styles'      => bizreview_styles(),
				'hasKey'      => '' !== bizreview_get_option( 'gookey' ),
				'settingsUrl' => admin_url( 'admin.php?page=bizreview-setting-admin' ),
			)
		) . ';',
		'before'
	);
}
add_action( 'enqueue_block_editor_assets', 'bizreview_block_editor_data' );

/**
 * Render callback: map block attributes onto shortcode attributes.
 *
 * @param array $attributes Block attributes.
 * @return string
 */
function bizreview_render_block( $attributes ) {
	$atts = array();
	foreach ( (array) $attributes as $key => $value ) {
		if ( is_bool( $value ) ) {
			$value = $value ? 'yes' : 'no';
		}
		$atts[ $key ] = $value;
	}
	// "style" is reserved for block supports, so the block calls it "template".
	if ( isset( $atts['template'] ) ) {
		$atts['style'] = $atts['template'];
		unset( $atts['template'] );
	}
	foreach ( array( 'write_review', 'show_date' ) as $key ) {
		if ( isset( $atts[ $key ] ) ) {
			$atts[ $key ] = 'yes' === $atts[ $key ] ? 'show' : 'hide';
		}
	}
	if ( isset( $atts['bg_color'] ) && '' === $atts['bg_color'] ) {
		$atts['bg_color'] = 'transparent';
	}

	$html = bizreview_render_google_reviews( $atts );
	if ( '' === $html ) {
		return '';
	}

	$wrapper = function_exists( 'get_block_wrapper_attributes' ) ? get_block_wrapper_attributes() : 'class="wp-block-bizreview-google-reviews"';
	return '<div ' . $wrapper . '>' . $html . '</div>';
}
