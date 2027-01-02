<?php
/**
 * Base of the providers whose reviews are in the review index.
 *
 * @package BizReview
 */

namespace ThemeAtelier\BizReview\Sources;

use ThemeAtelier\BizReview\Core\ReviewIndex;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reads from the index.
 */
abstract class Indexed extends Provider {

	/**
	 * Which rows belong to a widget.
	 *
	 * @param array $settings Widget settings.
	 * @param array $source   Source.
	 * @return array Arguments of ReviewIndex::find().
	 */
	abstract protected function scope( array $settings, array $source );

	/**
	 * Review of a row.
	 *
	 * @param array $row Index row.
	 * @return array
	 */
	abstract protected function review( array $row );

	/**
	 * Reviews for a widget. The rating and the number in the header are those
	 * of every review, not only of the ones the filters let through.
	 *
	 * @param array $source   Source.
	 * @param array $settings Widget settings.
	 * @return array
	 */
	public function fetch( array $source, array $settings ) {
		$scope = $this->scope( $settings, $source ) + array(
			'status' => 'publish',
			'hidden' => false,
		);
		$rows  = ReviewIndex::find(
			$scope + array(
				'min_rating'   => (int) $settings['min_rating'],
				'with_text'    => (bool) $settings['hide_empty'],
				'min_length'   => isset( $settings['min_length'] ) ? (int) $settings['min_length'] : 0,
				'words'        => Filter::words( $settings, 'words' ),
				'no_words'     => Filter::words( $settings, 'block_words' ),
				'sort'         => $settings['sort'],
				'pinned_first' => true,
				'limit'        => (int) $settings['limit'],
			)
		);
		$this->prime( $rows );
		return array(
			'business' => array(
				'name'      => get_bloginfo( 'name' ),
				'url'       => '',
				'address'   => '',
				'write_url' => '',
			) + ReviewIndex::stats( $scope ),
			'reviews'  => array_map(
				function ( $row ) {
					return $this->review( $row ) + array(
						'author'     => $row['author'],
						'author_url' => $row['author_url'],
						'avatar'     => '',
						'rating'     => (float) $row['rating'],
						'time'       => $row['reviewed_at'] ? (int) get_gmt_from_date( $row['reviewed_at'], 'U' ) : 0,
						'text'       => $row['content'],
						'title'      => $row['title'],
						'platform'   => $row['platform'],
						'pinned'     => (bool) (int) $row['pinned'],
					);
				},
				$rows
			),
		);
	}

	/**
	 * Load what review() needs in one query.
	 *
	 * @param array $rows Index rows.
	 * @return void
	 */
	protected function prime( array $rows ) {
		unset( $rows );
	}
}
