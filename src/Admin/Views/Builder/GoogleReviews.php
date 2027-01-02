<?php
/**
 * Shortcode builder: [bizr_google_place].
 *
 * @package BizReview
 */

namespace ThemeAtelier\BizReview\Admin\Views\Builder;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Google reviews.
 */
class GoogleReviews {

	/**
	 * Builder config.
	 *
	 * @return array
	 */
	public static function config() {
		return array(
			'tag'         => 'bizr_google_place',
			'title'       => __( 'Google reviews', 'bizreview' ),
			'description' => __( 'Choose options, preview your Google reviews and copy the shortcode.', 'bizreview' ),
			'ready'       => '' !== (string) bizreview_get_option( 'gookey' ),
			'setup'       => array(
				'text' => __( 'Save your Google API key to see a live preview.', 'bizreview' ),
				'link' => __( 'Go to Google settings', 'bizreview' ),
				'to'   => '/settings?section=google',
			),
			'fields'      => array_merge(
				array(
					Fields::heading( __( 'Reviews', 'bizreview' ) ),
					Fields::style( bizreview_styles(), 'grid' ),
					array(
						'id'          => 'place_id',
						'type'        => 'text',
						'mono'        => true,
						'title'       => __( 'Place ID', 'bizreview' ),
						'placeholder' => __( 'Default Place ID', 'bizreview' ),
						'default'     => '',
					),
					Fields::number( 'max_rows', __( 'Max reviews', 'bizreview' ), '5', 1, 5 ),
					Fields::number( 'min_rating', __( 'Min rating', 'bizreview' ), '1', 1, 5 ),
					array(
						'id'      => 'sort',
						'type'    => 'select',
						'title'   => __( 'Order', 'bizreview' ),
						'default' => 'default',
						'options' => array(
							'default' => __( 'Most relevant (Google)', 'bizreview' ),
							'newest'  => __( 'Newest first', 'bizreview' ),
							'highest' => __( 'Highest rating first', 'bizreview' ),
							'lowest'  => __( 'Lowest rating first', 'bizreview' ),
						),
					),
					Fields::toggle( 'place_info', __( 'Show business summary', 'bizreview' ), 'show', 'hide', 'show' ),
					Fields::toggle( 'hide_empty', __( 'Hide reviews without text', 'bizreview' ), 'yes', 'no', 'no' ),
				),
				Fields::modern(),
				Fields::section()
			),
		);
	}
}
