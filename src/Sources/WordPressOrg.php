<?php
/**
 * Reviews of a plugin on WordPress.org, through its public API.
 *
 * @package BizReview
 */

namespace ThemeAtelier\BizReview\Sources;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * WordPress.org.
 */
class WordPressOrg extends Remote {

	/**
	 * Name.
	 *
	 * @return string
	 */
	public function label() {
		return 'WordPress.org';
	}

	/**
	 * Fields of the connect form.
	 *
	 * @return array[]
	 */
	public function fields() {
		return array(
			array(
				'id'          => 'slug',
				'label'       => __( 'Address of the plugin', 'bizreview' ),
				'placeholder' => 'https://wordpress.org/plugins/your-plugin/',
				'help'        => __( 'WordPress.org has reviews for plugins and returns the 10 newest.', 'bizreview' ),
			),
		);
	}

	/**
	 * Rules.
	 *
	 * @return array
	 */
	public function rules() {
		return array( 'max' => 10 ) + parent::rules();
	}

	/**
	 * Slug from an address or a plain slug.
	 *
	 * @param array $values Values.
	 * @return array|\WP_Error
	 */
	protected function account( array $values ) {
		$slug = trim( (string) $values['slug'] );
		if ( preg_match( '#/plugins/([^/?\#]+)#', $slug, $found ) ) {
			$slug = $found[1];
		}
		if ( ! preg_match( '/^[a-z0-9-]+$/', $slug ) ) {
			return new \WP_Error( 'bizreview_source', __( 'Enter the address of a plugin on WordPress.org.', 'bizreview' ) );
		}
		return array(
			'account'  => $slug,
			'settings' => array(),
		);
	}

	/**
	 * Ask WordPress.org.
	 *
	 * @param string $account  Slug.
	 * @param array  $settings Not used.
	 * @param string $secret   Not used.
	 * @return array|\WP_Error
	 */
	protected function load( $account, array $settings, $secret ) {
		$data = $this->json( 'https://api.wordpress.org/plugins/info/1.2/?action=plugin_information&request%5Bslug%5D=' . rawurlencode( $account ) . '&request%5Bfields%5D%5Breviews%5D=1' );
		if ( is_wp_error( $data ) ) {
			return $data;
		}
		$url     = 'https://wordpress.org/support/plugin/' . $account . '/reviews/';
		$reviews = array();
		$html    = isset( $data['sections']['reviews'] ) ? (string) $data['sections']['reviews'] : '';
		foreach ( array_slice( explode( '<div class="review">', $html ), 1 ) as $part ) {
			$get       = static function ( $pattern ) use ( $part ) {
				return preg_match( $pattern, $part, $found ) ? html_entity_decode( trim( wp_strip_all_tags( $found[1] ) ), ENT_QUOTES, 'UTF-8' ) : '';
			};
			$author    = trim( preg_replace( '/\s*\([^()]*\)$/', '', $get( '#class="reviewer-name"[^>]*>(.*?)</a>#s' ) ) );
			$reviews[] = self::review(
				array(
					'author'     => $author,
					'author_url' => $get( '#<a href="(https://profiles\.wordpress\.org/[^"]+)"#' ),
					'avatar'     => str_replace( 's=16', 's=96', $get( "#<img[^>]+src='([^']+)'#" ) ),
					'rating'     => (float) $get( '/data-rating="([\d.]+)"/' ),
					'time'       => (int) strtotime( $get( '#class="review-date">(.*?)</span>#s' ) . ' UTC' ),
					'title'      => $get( '#class="review-title">(.*?)</h4>#s' ),
					'text'       => $get( '#<div class="review-body">(.*?)</div>\s*(?:</div>|$)#s' ),
					'platform'   => 'wordpress',
					'url'        => $url,
				)
			);
		}
		return array(
			'business' => self::business(
				array(
					'name'      => html_entity_decode( (string) $data['name'], ENT_QUOTES, 'UTF-8' ),
					'url'       => 'https://wordpress.org/plugins/' . $account . '/',
					'rating'    => round( (float) $data['rating'] / 20, 1 ),
					'count'     => (int) $data['num_ratings'],
					'write_url' => $url . '#new-post',
				)
			),
			'reviews'  => $reviews,
		);
	}

	/**
	 * Address where a customer can write a review.
	 *
	 * @param array $source Source.
	 * @return string
	 */
	public function review_link( array $source ) {
		return 'https://wordpress.org/support/plugin/' . $source['account'] . '/reviews/#new-post';
	}
}
