<?php
/**
 * Settings sections of BizReview Pro, shown locked. Nothing here is saved or
 * used by this plugin.
 *
 * @package BizReview
 */

namespace ThemeAtelier\BizReview\Admin\Views\Settings;

use ThemeAtelier\BizReview\Admin\Schema\SchemaRegistry;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Locked sections.
 */
class ProSections {

	/**
	 * Register the sections.
	 *
	 * @param string $prefix Option name.
	 * @return void
	 */
	public static function section( $prefix ) {
		$sections = array(
			array(
				'id'          => 'facebook',
				'title'       => __( 'Facebook', 'bizreview' ),
				'icon'        => 'thumbs-up',
				'description' => __( 'Show the recommendations of your Facebook Page with your own Page access token.', 'bizreview' ),
				'fields'      => array( __( 'Page ID', 'bizreview' ), __( 'Page access token', 'bizreview' ), __( 'Page name', 'bizreview' ) ),
			),
			array(
				'id'          => 'yelp',
				'title'       => __( 'Yelp', 'bizreview' ),
				'icon'        => 'star',
				'description' => __( 'Show Yelp review excerpts with your own Yelp API plan.', 'bizreview' ),
				'fields'      => array( __( 'API key', 'bizreview' ), __( 'Business ID', 'bizreview' ) ),
			),
			array(
				'id'          => 'general',
				'title'       => __( 'General', 'bizreview' ),
				'icon'        => 'gear',
				'description' => __( 'Choose the date format and the length of long reviews.', 'bizreview' ),
				'fields'      => array( __( 'Length of long reviews', 'bizreview' ), __( 'Review date format', 'bizreview' ) ),
			),
		);
		foreach ( $sections as $section ) {
			$section['pro_only'] = true;
			$section['fields']   = array_map(
				static function ( $title ) {
					return array(
						'type'     => 'text',
						'title'    => $title,
						'pro_only' => true,
					);
				},
				$section['fields']
			);
			SchemaRegistry::create_section( $prefix, $section );
		}
	}
}
