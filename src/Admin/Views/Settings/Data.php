<?php
/**
 * Settings: what happens to the data.
 *
 * @package BizReview
 */

namespace ThemeAtelier\BizReview\Admin\Views\Settings;

use ThemeAtelier\BizReview\Admin\Schema\SchemaRegistry;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Data section.
 */
class Data {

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
				'id'     => 'data',
				'title'  => __( 'Data', 'bizreview' ),
				'icon'   => 'database',
				'fields' => array(
					array(
						'type'  => 'heading',
						'title' => __( 'When the plugin is deleted', 'bizreview' ),
					),
					array(
						'id'        => 'delete_data',
						'type'      => 'switcher',
						'title'     => __( 'Delete all BizReview data', 'bizreview' ),
						'subtitle'  => __( 'Off: everything stays and is there again when you install the plugin later.', 'bizreview' ),
						'on_value'  => 'yes',
						'off_value' => 'no',
						'default'   => 'no',
					),
					array(
						'type'    => 'notice',
						'style'   => 'warning',
						'content' => esc_html__( 'Deletes your widgets, your own reviews, badges, sources and settings together with the plugin. Nothing is deleted while the other edition of BizReview is installed. WooCommerce reviews are never deleted.', 'bizreview' ),
					),
				),
			)
		);
	}
}
