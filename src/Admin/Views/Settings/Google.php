<?php
/**
 * Settings: Google.
 *
 * @package BizReview
 */

namespace ThemeAtelier\BizReview\Admin\Views\Settings;

use ThemeAtelier\BizReview\Admin\Schema\SchemaRegistry;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Google section.
 */
class Google {

	/**
	 * Register the section.
	 *
	 * @param string $prefix Option name.
	 * @return void
	 */
	public static function section( $prefix ) {
		SchemaRegistry::create_section(
			$prefix,
			array(
				'id'     => 'google',
				'title'  => __( 'Google', 'bizreview' ),
				'icon'   => 'map-pin',
				'fields' => array(
					array(
						'type'  => 'heading',
						'title' => __( 'Google Places connection', 'bizreview' ),
					),
					array(
						'id'    => 'gookey',
						'type'  => 'api_key',
						'title' => __( 'Google API key', 'bizreview' ),
						'subtitle' => __( 'Enable “Places API (New)” for this key in Google Cloud. Your server sends the requests: restrict the key to its IP address, or to the address of this website.', 'bizreview' ),
					),
					array(
						'id'    => 'gplaceid',
						'type'  => 'text',
						'mono'  => true,
						'title' => __( 'Default Place ID', 'bizreview' ),
						'subtitle' => __( 'Used when a shortcode, block or widget does not set its own Place ID.', 'bizreview' ),
						'desc'  => '<a href="https://developers.google.com/maps/documentation/places/web-service/place-id" target="_blank" rel="noopener">' . esc_html__( 'Find your Place ID', 'bizreview' ) . '</a>',
					),
					array(
						'type'        => 'connection_test',
						'title'       => __( 'Connection', 'bizreview' ),
						'subtitle'    => __( 'Asks Google with what you entered above. Save it afterwards.', 'bizreview' ),
						'test'        => '/tools/test-google',
						'params'      => array(
							'key'         => 'gookey',
							'place_id'    => 'gplaceid',
							'api_version' => 'api_version',
							'language'    => 'language',
						),
						'clear_cache' => __( 'Clear review cache', 'bizreview' ),
					),
					array(
						'type'  => 'heading',
						'title' => __( 'Request options', 'bizreview' ),
					),
					array(
						'id'      => 'api_version',
						'type'    => 'select',
						'title'   => __( 'Google API', 'bizreview' ),
						'default' => 'auto',
						'options' => array(
							'auto'   => __( 'Automatic (recommended)', 'bizreview' ),
							'new'    => __( 'Places API (New)', 'bizreview' ),
							'legacy' => __( 'Places API (Legacy)', 'bizreview' ),
						),
						'subtitle' => __( 'Automatic uses the Places API (New) and falls back to the legacy API for older keys. Google no longer lets new projects enable the legacy API.', 'bizreview' ),
					),
					array(
						'id'      => 'review_text',
						'type'    => 'select',
						'title'   => __( 'Review text', 'bizreview' ),
						'default' => 'original',
						'options' => array(
							'original'   => __( 'As the reviewer wrote it', 'bizreview' ),
							'translated' => __( 'Translated by Google', 'bizreview' ),
						),
						'subtitle' => __( 'Google translates reviews that were written in another language. Choose whether visitors see the original or the translation.', 'bizreview' ),
					),
					array(
						'id'              => 'language',
						'type'            => 'text',
						'mono'            => true,
						'title'           => __( 'Review language', 'bizreview' ),
						'placeholder'     => 'en',
						'subtitle' => __( 'Optional language code such as en, de or pt-BR, for dates, place names and translated reviews. Leave empty to use the language of your site.', 'bizreview' ),
						'pattern'         => '/^[A-Za-z]{2,3}(-[A-Za-z0-9]{2,8})?$/',
						'pattern_message' => __( 'Enter a language code such as en, de or pt-BR, or leave it empty.', 'bizreview' ),
					),
					array(
						'id'      => 'cache_hours',
						'type'    => 'number',
						'title'   => __( 'Refresh reviews every', 'bizreview' ),
						'unit'    => __( 'hours', 'bizreview' ),
						'default' => '6',
						'min'     => 1,
						'max'     => 24,
						'step'    => 1,
						'subtitle' => __( 'Shorter periods show new reviews sooner but use more API requests.', 'bizreview' ),
					),
				),
			)
		);
	}
}
