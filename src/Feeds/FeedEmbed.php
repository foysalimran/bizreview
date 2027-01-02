<?php
/**
 * Ways to put a saved feed on a page: [bizreview_feed id="12"], the
 * "Social Feed" block, an Elementor widget and a WPBakery element.
 *
 * @package BizReview
 */

namespace ThemeAtelier\BizReview\Feeds;

use ThemeAtelier\BizReview\Frontend\Blocks;
use ThemeAtelier\BizReview\Integrations\ElementorFeed;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Embedding.
 */
class FeedEmbed {

	const TAG   = 'bizreview_feed';
	const BLOCK = 'bizreview/feed';
	const FIND  = '/\[bizreview_feed\s[^\]]*?id=["\']?(\d+)|wp:bizreview\/feed\s+\{[^}]*?"id":(\d+)/';

	/**
	 * Hook in.
	 *
	 * @return void
	 */
	public static function init() {
		add_shortcode( self::TAG, array( __CLASS__, 'shortcode' ) );
		add_action( 'init', array( __CLASS__, 'block_type' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'early' ) );
		add_action(
			'elementor/widgets/register',
			static function ( $manager ) {
				$manager->register( new ElementorFeed() );
			}
		);
		add_action( 'vc_before_init', array( __CLASS__, 'wpbakery' ) );
	}

	/**
	 * [bizreview_feed id="12"].
	 *
	 * @param array|string $atts Attributes.
	 * @return string
	 */
	public static function shortcode( $atts ) {
		$atts = shortcode_atts( array( 'id' => 0 ), (array) $atts, self::TAG );
		return FeedRenderer::feed( absint( $atts['id'] ) );
	}

	/**
	 * Register the block.
	 *
	 * @return void
	 */
	public static function block_type() {
		FeedRenderer::assets();
		Blocks::script( 'feed', 'bizreview-feed-block' );
		register_block_type( BIZREVIEW_DIR_PATH . 'view/blocks/feed/', array( 'render_callback' => array( __CLASS__, 'block' ) ) );
	}

	/**
	 * Print the block.
	 *
	 * @param array $attributes Attributes.
	 * @return string
	 */
	public static function block( $attributes ) {
		$html = empty( $attributes['id'] ) ? '' : FeedRenderer::feed( absint( $attributes['id'] ) );
		return '' === $html ? '' : '<div ' . get_block_wrapper_attributes() . '>' . $html . '</div>';
	}

	/**
	 * Load the styles in the head when the page is known to hold a feed.
	 *
	 * @return void
	 */
	public static function early() {
		$post = is_singular() ? get_queried_object() : null;
		if ( ! $post instanceof \WP_Post || ! preg_match_all( self::FIND, $post->post_content, $found ) ) {
			return;
		}
		foreach ( array_unique( array_filter( array_merge( $found[1], $found[2] ) ) ) as $id ) {
			FeedRenderer::assets( FeedStore::settings( (int) $id ) );
		}
	}

	/**
	 * WPBakery element.
	 *
	 * @return void
	 */
	public static function wpbakery() {
		if ( ! function_exists( 'vc_map' ) ) {
			return;
		}
		$titles = array( __( 'Select a feed', 'bizreview' ) => '' );
		foreach ( FeedStore::titles() as $id => $title ) {
			$titles[ $title . ' (#' . $id . ')' ] = (string) $id;
		}
		vc_map(
			array(
				'name'     => __( 'Social Feed (BizReview)', 'bizreview' ),
				'base'     => self::TAG,
				'category' => 'Bizreview',
				'params'   => array(
					array(
						'type'        => 'dropdown',
						'heading'     => __( 'Feed', 'bizreview' ),
						'param_name'  => 'id',
						'value'       => $titles,
						'admin_label' => true,
					),
				),
			)
		);
	}
}
