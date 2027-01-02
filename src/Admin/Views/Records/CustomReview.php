<?php
/**
 * Fields of a custom review. The ids are the post meta keys.
 *
 * @package BizReview
 */

namespace ThemeAtelier\BizReview\Admin\Views\Records;

use ThemeAtelier\BizReview\Sources\Platforms;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Custom review.
 */
class CustomReview {

	const POST_TYPE = 'bizreview';

	/**
	 * Platforms of reviews and badges.
	 *
	 * @return array
	 */
	public static function platforms() {
		// The four earlier versions knew come first, "Other" last.
		$names = array_fill_keys( array( 'google', 'facebook', 'yelp', 'trustpilot' ), '' );
		foreach ( Platforms::all() as $id => $platform ) {
			$names[ $id ] = $platform['name'];
		}
		unset( $names['woocommerce'] );
		$names['other'] = __( 'Other', 'bizreview' );
		return $names;
	}

	/**
	 * Fields.
	 *
	 * @return array
	 */
	public static function fields() {
		$other = array( 'bizreviewreview_platform', '==', 'other' );
		return array(
			array(
				'type'  => 'heading',
				'title' => __( 'Reviewer', 'bizreview' ),
			),
			array(
				'id'       => 'bizreviewreviewer_name',
				'type'     => 'text',
				'title'    => __( 'Reviewer name', 'bizreview' ),
				'subtitle' => __( 'Enter the name to show with the review.', 'bizreview' ),
			),
			array(
				'id'          => 'bizreviewreviewe_url',
				'type'        => 'url',
				'title'       => __( 'Reviewer profile URL (optional)', 'bizreview' ),
				'subtitle'    => __( 'Link the name to the reviewer’s profile or website.', 'bizreview' ),
				'placeholder' => 'https://',
			),
			array(
				'id'       => 'bizreviewreviewer_pic',
				'type'     => 'media',
				'title'    => __( 'Reviewer image', 'bizreview' ),
				'subtitle' => __( 'Choose a photo of the reviewer. Without one, the first letter of the name can be shown.', 'bizreview' ),
			),
			array(
				'type'  => 'heading',
				'title' => __( 'Review', 'bizreview' ),
			),
			array(
				'id'       => 'bizreviewreview_rating',
				'type'     => 'button_set',
				'title'    => __( 'Rating', 'bizreview' ),
				'subtitle' => __( 'Choose how many stars the reviewer gave.', 'bizreview' ),
				'default'  => '5',
				'options'  => array(
					'1' => '1 ★',
					'2' => '2 ★',
					'3' => '3 ★',
					'4' => '4 ★',
					'5' => '5 ★',
				),
			),
			array(
				'id'       => 'bizreviewreviewer_date',
				'type'     => 'date',
				'title'    => __( 'Review date', 'bizreview' ),
				'subtitle' => __( 'Set the day the review was written. Without one, the day you added it is used.', 'bizreview' ),
			),
			array(
				'id'       => 'bizreviewcontent',
				'type'     => 'textarea',
				'title'    => __( 'Review content', 'bizreview' ),
				'subtitle' => __( 'Enter the text of the review, in the reviewer’s own words.', 'bizreview' ),
				'rows'     => 7,
			),
			array(
				'type'  => 'heading',
				'title' => __( 'Platform', 'bizreview' ),
			),
			array(
				'id'       => 'bizreviewreview_platform',
				'type'     => 'select',
				'title'    => __( 'Platform', 'bizreview' ),
				'subtitle' => __( 'Choose where the review was written. Pick “Other” to use a name and logo of your own.', 'bizreview' ),
				'default'  => 'google',
				'initial'  => 'other',
				'options'  => self::platforms(),
			),
			array(
				'id'         => 'bizreviewplatform_name',
				'type'       => 'text',
				'title'      => __( 'Platform name', 'bizreview' ),
				'subtitle'   => __( 'Enter the name of the platform to show with the review.', 'bizreview' ),
				'dependency' => $other,
			),
			array(
				'id'         => 'bizreviewplatform_pic',
				'type'       => 'media',
				'title'      => __( 'Platform image', 'bizreview' ),
				'subtitle'   => __( 'Choose the logo of the platform. A square picture works best.', 'bizreview' ),
				'dependency' => $other,
			),
		);
	}
}
