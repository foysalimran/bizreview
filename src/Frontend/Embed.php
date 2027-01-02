<?php
/**
 * Ways to put a saved widget on a page: [bizreview id="12"], the
 * "BizReview widget" block and the Elementor widget.
 *
 * @package BizReview
 */

namespace ThemeAtelier\BizReview\Frontend;

use ThemeAtelier\BizReview\Core\WidgetStore;
use ThemeAtelier\BizReview\Integrations\ElementorWidget;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Shortcode, block and Elementor registration.
 */
class Embed {

	const TAG   = 'bizreview';
	const BLOCK = 'bizreview/widget';

	/**
	 * Hook in.
	 *
	 * @return void
	 */
	public static function init() {
		add_shortcode( self::TAG, array( __CLASS__, 'shortcode' ) );
		add_action( 'init', array( __CLASS__, 'register_block' ) );
		add_action(
			'elementor/widgets/register',
			static function ( $manager ) {
				$manager->register( new ElementorWidget() );
			}
		);
		add_action( 'vc_before_init', array( __CLASS__, 'wpbakery' ) );
	}

	/**
	 * WPBakery: an element that writes the shortcode of a saved widget.
	 *
	 * @return void
	 */
	public static function wpbakery() {
		if ( ! function_exists( 'vc_map' ) ) {
			return;
		}
		$titles = array( __( 'Select a widget', 'bizreview' ) => '' );
		foreach ( WidgetStore::titles() as $id => $title ) {
			// WPBakery lists by name, and two widgets may share one.
			$titles[ $title . ' (#' . $id . ')' ] = (string) $id;
		}
		vc_map(
			array(
				'name'     => __( 'BizReview Widget', 'bizreview' ),
				'base'     => self::TAG,
				'category' => 'Bizreview',
				'params'   => array(
					array(
						'type'        => 'dropdown',
						'heading'     => __( 'Widget', 'bizreview' ),
						'param_name'  => 'id',
						'value'       => $titles,
						'admin_label' => true,
					),
				),
			)
		);
	}

	/**
	 * [bizreview id="12"].
	 *
	 * @param array|string $atts Attributes.
	 * @return string
	 */
	public static function shortcode( $atts ) {
		$atts = shortcode_atts( array( 'id' => 0 ), (array) $atts, self::TAG );
		return Renderer::widget( absint( $atts['id'] ) );
	}

	/**
	 * Register the block.
	 *
	 * @return void
	 */
	public static function register_block() {
		Assets::register();
		Blocks::script( 'widget', 'bizreview-widget-block' );
		register_block_type( BIZREVIEW_DIR_PATH . 'view/blocks/widget/', array( 'render_callback' => array( __CLASS__, 'block' ) ) );
	}

	/**
	 * Print the block.
	 *
	 * @param array $attributes Block attributes.
	 * @return string
	 */
	public static function block( $attributes ) {
		$id = isset( $attributes['id'] ) ? absint( $attributes['id'] ) : 0;
		if ( ! $id ) {
			return '';
		}
		$html = Renderer::widget( $id );
		return '' === $html ? '' : '<div ' . get_block_wrapper_attributes() . '>' . $html . '</div>';
	}
}
