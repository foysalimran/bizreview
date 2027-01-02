<?php
/**
 * The site's own reviews: "bizreview" posts with the meta keys BizReview Pro
 * has always used.
 *
 * @package BizReview
 */

namespace ThemeAtelier\BizReview\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Post type and mapping to the index.
 */
class OwnReviews {

	const TYPE     = 'bizreview';
	const TAXONOMY = 'review_category';
	const PREFIX   = 'bizreview';

	/**
	 * Hook in.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ), 3 );
	}

	/**
	 * Register the type where BizReview Pro has not done it already. It has
	 * no public pages here: the reviews are shown by widgets.
	 *
	 * @return void
	 */
	public static function register() {
		if ( ! post_type_exists( self::TYPE ) ) {
			register_post_type(
				self::TYPE,
				array(
					'label'     => __( 'Reviews', 'bizreview' ),
					'public'    => false,
					'rewrite'   => false,
					'query_var' => false,
					'supports'  => array( 'title' ),
				)
			);
		}
		if ( ! taxonomy_exists( self::TAXONOMY ) ) {
			register_taxonomy(
				self::TAXONOMY,
				array( self::TYPE ),
				array(
					'label'        => __( 'Categories', 'bizreview' ),
					'public'       => false,
					'rewrite'      => false,
					'hierarchical' => true,
				)
			);
		}
	}

	/**
	 * Index row of a review.
	 *
	 * @param int $id Post ID.
	 * @return array|null Null when it must not be in the index.
	 */
	public static function row( $id ) {
		$post = get_post( $id );
		if ( ! $post || self::TYPE !== $post->post_type || in_array( $post->post_status, array( 'trash', 'auto-draft', 'inherit' ), true ) ) {
			return null;
		}
		$meta = static function ( $key ) use ( $id ) {
			$value = get_post_meta( $id, self::PREFIX . $key, true );
			return is_scalar( $value ) ? (string) $value : '';
		};
		$time = strtotime( $meta( 'reviewer_date' ) );
		return array(
			'external_id' => (string) $id,
			'object_id'   => (int) $id,
			'item_id'     => 0,
			'rating'      => max( 0, min( 5, (float) $meta( 'review_rating' ) ) ),
			'content'     => trim( wp_strip_all_tags( $meta( 'content' ) ) ),
			'author'      => '' !== $meta( 'reviewer_name' ) ? $meta( 'reviewer_name' ) : $post->post_title,
			'author_url'  => $meta( 'reviewe_url' ),
			'avatar'      => $meta( 'reviewer_pic' ),
			'platform'    => $meta( 'review_platform' ),
			'status'      => 'publish' === $post->post_status ? 'publish' : ( 'pending' === $post->post_status ? 'pending' : 'draft' ),
			'reviewed_at' => $time ? gmdate( 'Y-m-d H:i:s', $time ) : $post->post_date,
		);
	}
}
