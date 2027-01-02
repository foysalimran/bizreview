<?php
/**
 * Styles and scripts of widgets, loaded only where a widget is shown.
 *
 * @package BizReview
 */

namespace ThemeAtelier\BizReview\Frontend;

use ThemeAtelier\BizReview\Core\WidgetStore;
use ThemeAtelier\BizReview\Edition\Edition;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Widget assets.
 */
class Assets {

	const HANDLE = 'bizreview-widget';

	/**
	 * Hook in.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'early' ) );
	}

	/**
	 * Register the stylesheet (once).
	 *
	 * @return void
	 */
	public static function register() {
		bizreview_register_frontend_assets();
		if ( ! wp_style_is( self::HANDLE, 'registered' ) ) {
			wp_register_style( self::HANDLE, BIZREVIEW_DIR_URL . 'assets/css/widget.css', array( 'bizreview-modern' ), BIZREVIEW_VERSION );
			wp_register_script( self::HANDLE, BIZREVIEW_DIR_URL . 'assets/js/widget.js', array(), BIZREVIEW_VERSION, true );
		}
	}

	/**
	 * Enqueue what a layout needs.
	 *
	 * @param string $layout Layout.
	 * @return void
	 */
	public static function enqueue( $layout = 'grid' ) {
		self::register();
		wp_enqueue_style( self::HANDLE );
		if ( 'badge' !== $layout ) {
			wp_enqueue_script( 'bizreview-modern' );
		}
		if ( in_array( $layout, array( 'slider', 'spotlight' ), true ) ) {
			Carousel::assets();
		}
		Edition::widget_assets();
	}

	/**
	 * Load the styles in the head when the content is known to hold a widget,
	 * so the page does not jump. Elsewhere they load when it is printed.
	 *
	 * @return void
	 */
	public static function early() {
		$post = is_singular() ? get_queried_object() : null;
		if ( ! $post instanceof \WP_Post ) {
			return;
		}
		$layouts = array();
		if ( has_shortcode( $post->post_content, Embed::TAG ) || has_block( Embed::BLOCK, $post ) ) {
			preg_match_all( '/\[bizreview\s[^\]]*?id=["\']?(\d+)|wp:bizreview\/widget\s+\{[^}]*?"id":(\d+)/', $post->post_content, $found );
			foreach ( array_unique( array_filter( array_merge( $found[1], $found[2] ) ) ) as $id ) {
				$settings  = WidgetStore::settings( (int) $id );
				$layouts[] = $settings ? $settings['layout'] : '';
			}
		}
		foreach ( array_unique( array_filter( $layouts ) ) as $layout ) {
			self::enqueue( $layout );
		}
	}
}
