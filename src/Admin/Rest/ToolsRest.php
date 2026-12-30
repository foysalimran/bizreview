<?php
/**
 * REST: connection test, temporary copies and the shortcode builder.
 *
 * @package BizReview
 */

namespace ThemeAtelier\BizReview\Admin\Rest;

use ThemeAtelier\BizReview\Admin\Schema\SchemaRegistry;
use ThemeAtelier\BizReview\Admin\Views\BizReviewBuilders;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Tools endpoints.
 */
class ToolsRest extends AbstractRestController {

	/**
	 * Routes.
	 *
	 * @return void
	 */
	public function register_routes() {
		$this->route( '/tools/test-google', 'POST', 'test_google', $this->text_args( array( 'key', 'place_id', 'api_version', 'language' ) ) );
		$this->route( '/tools/clear-cache', 'POST', 'clear_cache' );
		$this->route( '/builders', 'GET', 'builders' );
		$this->route(
			'/preview',
			'POST',
			'preview',
			array(
				'tag'  => array(
					'type'     => 'string',
					'required' => true,
				),
				'atts' => array(
					'type'    => 'object',
					'default' => array(),
				),
			)
		);
	}

	/**
	 * Test the API key and Place ID on the screen, saved or not.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return array|\WP_Error
	 */
	public function test_google( $request ) {
		$options = bizreview_get_options();
		$param   = static function ( $name, $key ) use ( $request, $options ) {
			$value = $request->get_param( $name );
			return null === $value ? (string) $options[ $key ] : trim( $value );
		};
		$api     = new \BizReview_Google_API(
			array(
				'apikey'      => $param( 'key', 'gookey' ),
				'placeid'     => $param( 'place_id', 'gplaceid' ),
				'api_version' => $param( 'api_version', 'api_version' ),
				'language'    => $param( 'language', 'language' ),
			)
		);
		$data    = $api->get_place_data( true );
		if ( empty( $data ) ) {
			return $this->fail( $api->get_last_error() );
		}

		$labels = array(
			'new'    => __( 'Places API (New)', 'bizreview' ),
			'legacy' => __( 'Places API (Legacy)', 'bizreview' ),
		);
		$source = $api->get_source();

		return array(
			'name'    => isset( $data['name'] ) ? $data['name'] : '',
			'address' => isset( $data['formatted_address'] ) ? $data['formatted_address'] : '',
			'rating'  => isset( $data['rating'] ) ? round( (float) $data['rating'], 1 ) : '',
			'total'   => isset( $data['user_ratings_total'] ) ? (int) $data['user_ratings_total'] : 0,
			'reviews' => isset( $data['reviews'] ) ? count( $data['reviews'] ) : 0,
			'api'     => isset( $labels[ $source ] ) ? $labels[ $source ] : $source,
			'legacy'  => 'legacy' === $source,
		);
	}

	/**
	 * Delete the temporary copies of API answers.
	 *
	 * @return array
	 */
	public function clear_cache() {
		bizreview_flush_cache();
		return array( 'message' => __( 'Done. Reviews are requested again on the next page view.', 'bizreview' ) );
	}

	/**
	 * Builders as the app reads them.
	 *
	 * @return array
	 */
	public static function builders_payload() {
		$builders = array();
		foreach ( BizReviewBuilders::all() as $builder ) {
			$builder['fields'] = SchemaRegistry::client_fields( $builder['fields'] );
			$builders[]        = $builder;
		}
		return array( 'builders' => $builders );
	}

	/**
	 * GET /builders.
	 *
	 * @return array
	 */
	public function builders() {
		return self::builders_payload();
	}

	/**
	 * Render a shortcode as a small page of its own, with the styles and
	 * scripts visitors get. The app shows it in a frame.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return array|\WP_Error
	 */
	public function preview( $request ) {
		$builder = null;
		foreach ( BizReviewBuilders::all() as $candidate ) {
			if ( $candidate['tag'] === $request->get_param( 'tag' ) ) {
				$builder = $candidate;
			}
		}
		if ( ! $builder ) {
			return $this->fail( __( 'Unknown shortcode.', 'bizreview' ), 404 );
		}

		$fields = SchemaRegistry::by_id( $builder['fields'] );
		$code   = '[' . $builder['tag'];
		foreach ( array_intersect_key( (array) $request->get_param( 'atts' ), $fields ) as $name => $value ) {
			$value = is_scalar( $value ) ? sanitize_text_field( (string) $value ) : '';
			$code .= sprintf( ' %1$s="%2$s"', $name, str_replace( array( '"', '[', ']' ), '', $value ) );
		}
		$code .= ']';

		// What the shortcode enqueues while it runs is what the frame needs.
		$styles  = wp_styles()->queue;
		$scripts = wp_scripts()->queue;
		$html    = do_shortcode( $code );
		$styles  = array_diff( wp_styles()->queue, $styles );
		$scripts = array_diff( wp_scripts()->queue, $scripts );

		ob_start();
		if ( $styles ) {
			wp_print_styles( $styles );
		}
		$head = ob_get_clean();
		ob_start();
		if ( $scripts ) {
			wp_print_scripts( $scripts );
		}
		$foot = ob_get_clean();

		if ( '' === trim( $html ) ) {
			$html = '<p style="padding:16px;margin:0">' . esc_html__( 'There is nothing to show with these options.', 'bizreview' ) . '</p>';
		}

		return array(
			'html' => '<!doctype html><html lang="' . esc_attr( get_bloginfo( 'language' ) ) . '"' . ( is_rtl() ? ' dir="rtl"' : '' ) . '><head><meta charset="utf-8"><base target="_blank">'
				. '<style>body{margin:0;display:flow-root;font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif;font-size:16px;line-height:1.5}</style>'
				. $head . '</head><body>' . $html . $foot . '</body></html>',
		);
	}
}
