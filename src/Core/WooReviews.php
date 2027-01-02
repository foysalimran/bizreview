<?php
/**
 * WooCommerce product reviews: comments on products.
 *
 * @package BizReview
 */

namespace ThemeAtelier\BizReview\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Mapping to the index.
 */
class WooReviews {

	/**
	 * Whether a comment is a product review (not an answer to one).
	 *
	 * @param \WP_Comment $comment Comment.
	 * @return bool
	 */
	public static function is_review( $comment ) {
		return 'product' === get_post_type( (int) $comment->comment_post_ID )
			&& in_array( $comment->comment_type, array( '', 'comment', 'review' ), true )
			&& ! (int) $comment->comment_parent
			&& (float) get_comment_meta( $comment->comment_ID, 'rating', true ) > 0;
	}

	/**
	 * Index row of a review.
	 *
	 * @param int $id Comment ID.
	 * @return array|null Null when it must not be in the index.
	 */
	public static function row( $id ) {
		$comment = get_comment( $id );
		if ( ! $comment || ! in_array( (string) $comment->comment_approved, array( '0', '1' ), true ) || ! self::is_review( $comment ) ) {
			return null;
		}
		return array(
			'external_id' => (string) $id,
			'object_id'   => (int) $id,
			'item_id'     => (int) $comment->comment_post_ID,
			'rating'      => max( 0, min( 5, (float) get_comment_meta( $id, 'rating', true ) ) ),
			'content'     => trim( wp_strip_all_tags( $comment->comment_content ) ),
			'author'      => $comment->comment_author,
			'author_url'  => '',
			'avatar'      => '',
			'platform'    => '',
			'status'      => '1' === (string) $comment->comment_approved ? 'publish' : 'pending',
			'reviewed_at' => $comment->comment_date,
		);
	}
}
