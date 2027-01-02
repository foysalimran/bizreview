<?php
/**
 * Product reviews of this shop.
 *
 * @package BizReview
 */

namespace ThemeAtelier\BizReview\Sources;

use ThemeAtelier\BizReview\Edition\Edition;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * WooCommerce reviews.
 */
class WooCommerce extends Indexed {

	/**
	 * Name.
	 *
	 * @return string
	 */
	public function label() {
		return __( 'WooCommerce product reviews', 'bizreview' );
	}

	/**
	 * Only while WooCommerce is active.
	 *
	 * @return bool
	 */
	public function available() {
		return class_exists( 'WooCommerce', false );
	}

	/**
	 * The product a visitor is looking at, 0 elsewhere.
	 *
	 * @return int
	 */
	private static function current_product() {
		return is_singular( 'product' ) ? (int) get_queried_object_id() : 0;
	}

	/**
	 * Reviews of the shop, or of the product on whose page the widget is.
	 *
	 * @param array $settings Widget settings.
	 * @param array $source   Source.
	 * @return array
	 */
	protected function scope( array $settings, array $source ) {
		return array(
			'provider' => 'woocommerce',
			'item_id'  => 'current' === $settings['products'] ? self::current_product() : 0,
		);
	}

	/**
	 * Comments and products in one query each.
	 *
	 * @param array $rows Index rows.
	 * @return void
	 */
	protected function prime( array $rows ) {
		_prime_comment_caches( array_map( 'intval', wp_list_pluck( $rows, 'object_id' ) ), false );
		_prime_post_caches( array_map( 'intval', array_unique( wp_list_pluck( $rows, 'item_id' ) ) ), false, false );
	}

	/**
	 * Avatar and product. The e-mail address stays with the comment.
	 *
	 * @param array $row Index row.
	 * @return array
	 */
	protected function review( array $row ) {
		$product = (int) $row['item_id'];
		$shown   = $product && 'publish' === get_post_status( $product ) && self::current_product() !== $product;
		$avatar  = get_option( 'show_avatars' ) ? get_avatar_url( get_comment( (int) $row['object_id'] ), array( 'size' => 96 ) ) : '';
		return array(
			'avatar'   => $avatar ? $avatar : '',
			'photos'   => Edition::review_photos( 'comment', (int) $row['object_id'] ),
			'notes'    => Edition::review_notes( (int) $row['object_id'] ),
			'item'     => $shown ? get_the_title( $product ) : '',
			'item_url' => $shown ? get_permalink( $product ) : '',
		);
	}
}
