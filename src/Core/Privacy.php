<?php
/**
 * WordPress privacy tools.
 *
 * Product reviews are comments, so WordPress exports and erases them itself.
 * It changes them without telling plugins, so the copies in the review index
 * are cleaned here, before WordPress removes the address they are found by.
 *
 * @package BizReview
 */

namespace ThemeAtelier\BizReview\Core;

use ThemeAtelier\BizReview\Collect\Form;
use ThemeAtelier\BizReview\Collect\Requests;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Eraser and policy text.
 */
class Privacy {

	/**
	 * Hook in.
	 *
	 * @return void
	 */
	public static function init() {
		add_filter(
			'wp_privacy_personal_data_erasers',
			static function ( $erasers ) {
				return array(
					'bizreview' => array(
						'eraser_friendly_name' => 'BizReview',
						'callback'             => array( __CLASS__, 'erase' ),
					),
				) + $erasers;
			},
			99
		);
		add_filter(
			'wp_privacy_personal_data_exporters',
			static function ( $exporters ) {
				return $exporters + array(
					'bizreview' => array(
						'exporter_friendly_name' => 'BizReview',
						'callback'               => array( __CLASS__, 'export' ),
					),
				);
			}
		);
		add_action( 'admin_init', array( __CLASS__, 'policy' ) );
	}

	/**
	 * Reviews a person sent with the form.
	 *
	 * @param string $email Address.
	 * @return \WP_Post[]
	 */
	private static function sent( $email ) {
		return '' === $email ? array() : get_posts(
			array(
				'post_type'   => OwnReviews::TYPE,
				'post_status' => array( 'publish', 'pending', 'draft', 'trash' ),
				'numberposts' => 500,
				'meta_key'    => Form::EMAIL, // phpcs:ignore WordPress.DB.SlowDBQuery -- Rare, started by an administrator.
				'meta_value'  => $email, // phpcs:ignore WordPress.DB.SlowDBQuery -- See above.
			)
		);
	}

	/**
	 * What is stored about a person.
	 *
	 * @param string $email Address.
	 * @return array
	 */
	public static function export( $email ) {
		$email = trim( (string) $email );
		$items = array();
		foreach ( self::sent( $email ) as $post ) {
			$data = array();
			foreach ( array(
				'reviewer_name' => __( 'Name', 'bizreview' ),
				'review_rating' => __( 'Rating', 'bizreview' ),
				'content'       => __( 'Review', 'bizreview' ),
				'reviewer_date' => __( 'Date', 'bizreview' ),
			) as $key => $label ) {
				$data[] = array(
					'name'  => $label,
					'value' => (string) get_post_meta( $post->ID, OwnReviews::PREFIX . $key, true ),
				);
			}
			$items[] = array(
				'group_id'    => 'bizreview',
				'group_label' => __( 'Reviews', 'bizreview' ),
				'item_id'     => 'bizreview-' . $post->ID,
				'data'        => $data,
			);
		}
		foreach ( Requests::of( $email ) as $row ) {
			$items[] = array(
				'group_id'    => 'bizreview-requests',
				'group_label' => __( 'Emails asking for a review', 'bizreview' ),
				'item_id'     => 'bizreview-request-' . $row['id'],
				'data'        => array(
					array(
						'name'  => __( 'Name', 'bizreview' ),
						'value' => $row['name'],
					),
					array(
						'name'  => __( 'Date', 'bizreview' ),
						'value' => (string) $row['sent_at'],
					),
				),
			);
		}
		return array(
			'data' => $items,
			'done' => true,
		);
	}

	/**
	 * Remove a person: the reviews and requests they sent or got, and their
	 * name in the copies of product reviews.
	 *
	 * @param string $email Address.
	 * @return array
	 */
	public static function erase( $email ) {
		$email = trim( (string) $email );
		$done  = ReviewIndex::anonymize( $email, __( 'Anonymous', 'bizreview' ) ) + Requests::erase( $email );
		foreach ( self::sent( $email ) as $post ) {
			wp_delete_post( $post->ID, true );
			++$done;
		}
		return array(
			'items_removed'  => $done > 0,
			'items_retained' => false,
			'messages'       => array(),
			'done'           => true,
		);
	}

	/**
	 * Suggested text for the site's privacy policy.
	 *
	 * @return void
	 */
	public static function policy() {
		if ( function_exists( 'wp_add_privacy_policy_content' ) ) {
			wp_add_privacy_policy_content(
				'BizReview',
				wp_kses_post(
					'<p>' . __( 'Our pages show reviews with the reviewer’s name, picture, rating and text. Google reviews are requested from Google by our server and kept for a short time. Reviewer pictures of Google reviews are loaded from Google, which receives your IP address.', 'bizreview' ) . '</p>'
					. '<p>' . __( 'Reviews from other platforms may load pictures from those platforms in the same way.', 'bizreview' ) . '</p>'
					. '<p>' . __( 'When you send a review with our form, we store your name, rating, text and, if you enter it, your email address, which is not published. To stop abuse we keep a code made from your IP address for one hour.', 'bizreview' ) . '</p>'
					. '<p>' . __( 'After a purchase we may ask you for a review by email. We store your name, email address and the date. Every such email has a link to stop them.', 'bizreview' ) . '</p>'
				)
			);
		}
	}
}
