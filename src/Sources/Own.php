<?php
/**
 * Reviews and testimonials the site owner added.
 *
 * @package BizReview
 */

namespace ThemeAtelier\BizReview\Sources;

use ThemeAtelier\BizReview\Collect\Settings;
use ThemeAtelier\BizReview\Core\Languages;
use ThemeAtelier\BizReview\Edition\Edition;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Own reviews.
 */
class Own extends Indexed {

	/**
	 * Name.
	 *
	 * @return string
	 */
	public function label() {
		return __( 'Your own reviews', 'bizreview' );
	}

	/**
	 * All own reviews, or one category.
	 *
	 * @param array $settings Widget settings.
	 * @param array $source   Source.
	 * @return array
	 */
	protected function scope( array $settings, array $source ) {
		return array(
			'provider'    => 'own',
			'category'    => Languages::category( isset( $settings['category'] ) ? $settings['category'] : 0 ),
			'not_objects' => Languages::hidden(),
		);
	}

	/**
	 * Reviews for a widget. "Write a review" opens the site's own form.
	 *
	 * @param array $source   Source.
	 * @param array $settings Widget settings.
	 * @return array
	 */
	public function fetch( array $source, array $settings ) {
		$data = parent::fetch( $source, $settings );

		$data['business']['write_url'] = '' === $settings['write_url'] ? Settings::get( 'form_page' ) : '';
		return $data;
	}

	/**
	 * Meta of the reviews in one query.
	 *
	 * @param array $rows Index rows.
	 * @return void
	 */
	protected function prime( array $rows ) {
		_prime_post_caches( array_map( 'intval', wp_list_pluck( $rows, 'object_id' ) ), false, true );
	}

	/**
	 * Picture and platform name.
	 *
	 * @param array $row Index row.
	 * @return array
	 */
	protected function review( array $row ) {
		$picture = $row['avatar'] ? wp_get_attachment_image_url( (int) $row['avatar'], 'thumbnail' ) : '';
		$review  = array(
			'avatar'        => $picture ? $picture : '',
			'platform_name' => Platforms::name( $row['platform'] ),
			'photos'        => Edition::review_photos( 'post', (int) $row['object_id'] ),
		);
		if ( 'other' === $row['platform'] ) {
			$logo                    = wp_get_attachment_image_url( (int) get_post_meta( $row['object_id'], 'bizreviewplatform_pic', true ), 'thumbnail' );
			$review['platform_name'] = (string) get_post_meta( $row['object_id'], 'bizreviewplatform_name', true );
			$review['platform_logo'] = $logo ? $logo : '';
		}
		return $review;
	}
}
