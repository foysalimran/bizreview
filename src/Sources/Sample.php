<?php
/**
 * Made-up reviews for the preview of a widget
 * without a source. Never shown to visitors.
 *
 * @package BizReview
 */

namespace ThemeAtelier\BizReview\Sources;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Sample data.
 */
class Sample {

	/**
	 * Data in the form Registry::fetch() returns.
	 *
	 * @param int $limit Number of reviews.
	 * @return array
	 */
	public static function data( $limit = 6 ) {
		$items   = array(
			array( 'Amelia Hart', 5, __( 'They answered every question before I had to ask. The work was finished a day early and looks better than the pictures.', 'bizreview' ) ),
			array( 'Marco Silva', 5, __( 'Friendly, fast and fair.', 'bizreview' ) ),
			array( 'Priya Nair', 4, __( 'Lovely people and a careful job. Parking nearby is a little hard to find, so plan a few extra minutes for it.', 'bizreview' ) ),
			array( 'Jonas Weber', 5, __( 'Third time here and the third time I leave happy. You can tell that they enjoy what they do.', 'bizreview' ) ),
			array( 'Chloe Martin', 5, __( 'Clear prices, no surprises. I have already recommended them to two friends.', 'bizreview' ) ),
			array( 'Kenji Mori', 4, __( 'Good advice and honest about what I did not need.', 'bizreview' ) ),
		);
		$reviews = array();
		foreach ( array_slice( $items, 0, $limit ) as $i => $item ) {
			$reviews[] = array(
				'author'     => $item[0],
				'author_url' => '',
				'avatar'     => '',
				'rating'     => $item[1],
				'time'       => time() - ( 3 + 9 * $i ) * DAY_IN_SECONDS,
				'text'       => $item[2],
				'platform'   => '',
			);
		}
		return array(
			'provider' => 'sample',
			'rules'    => array(
				'store'   => true,
				'max'     => 0,
				'names'   => true,
				'sort'    => true,
				'filter'  => true,
				'combine' => true,
			),
			'business' => array(
				'name'      => __( 'Your business', 'bizreview' ),
				'url'       => '',
				'address'   => '',
				'rating'    => 4.8,
				'count'     => 126,
				'write_url' => '#',
			),
			'reviews'  => $reviews,
		);
	}
}
