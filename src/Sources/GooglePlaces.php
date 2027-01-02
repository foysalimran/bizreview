<?php
/**
 * Google reviews through the Places API with the site's own key.
 *
 * Google allows a temporary copy of the answer only, so these reviews never
 * enter the review index. BizReview_Google_API keeps the copy.
 *
 * @package BizReview
 */

namespace ThemeAtelier\BizReview\Sources;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Google Places.
 */
class GooglePlaces extends Provider {

	/**
	 * Name.
	 *
	 * @return string
	 */
	public function label() {
		return __( 'Google', 'bizreview' );
	}

	/**
	 * A Place ID is needed.
	 *
	 * @return bool
	 */
	public function needs_account() {
		return true;
	}

	/**
	 * Google's rules.
	 *
	 * @return array
	 */
	public function rules() {
		return array(
			'store' => false,
			'max'   => 5,
			'names' => false,
		) + parent::rules();
	}

	/**
	 * Ask Google (or the temporary copy) about a place.
	 *
	 * @param string $place_id Place ID.
	 * @param bool   $fresh    Skip the temporary copy.
	 * @return array|\WP_Error Answer of BizReview_Google_API.
	 */
	public static function place( $place_id, $fresh = false ) {
		$options = bizreview_get_options();
		$api     = new \BizReview_Google_API(
			array(
				'apikey'      => $options['gookey'],
				'placeid'     => $place_id,
				'api_version' => $options['api_version'],
				'language'    => $options['language'],
			)
		);
		$data    = $api->get_place_data( $fresh );
		if ( empty( $data ) ) {
			$error = $api->get_last_error();
			return new \WP_Error( 'bizreview_google', $error ? $error : __( 'Google returned no data for this place.', 'bizreview' ) );
		}
		return $data;
	}

	/**
	 * Find places by name. The newer Places API is asked first, then the
	 * older one, because a key may have only one of them enabled.
	 *
	 * @param string $text Name, with or without a city.
	 * @param string $key  API key.
	 * @return array[]|\WP_Error id, name, detail.
	 */
	public static function search( $text, $key ) {
		$version = (string) bizreview_get_option( 'api_version' );
		$error   = '';
		if ( 'legacy' !== $version ) {
			$response = wp_remote_post(
				'https://places.googleapis.com/v1/places:autocomplete',
				array(
					'timeout' => 12,
					'headers' => array(
						'Content-Type'   => 'application/json',
						'X-Goog-Api-Key' => $key,
						'Referer'        => home_url( '/' ),
					),
					'body'    => wp_json_encode(
						array(
							'input' => $text,
							'includePureServiceAreaBusinesses' => true,
						)
					),
				)
			);
			$body     = json_decode( wp_remote_retrieve_body( $response ), true );
			if ( is_array( $body ) && 200 === (int) wp_remote_retrieve_response_code( $response ) ) {
				$items = array();
				foreach ( isset( $body['suggestions'] ) ? (array) $body['suggestions'] : array() as $item ) {
					if ( isset( $item['placePrediction']['placeId'] ) ) {
						$place   = $item['placePrediction'];
						$parts   = isset( $place['structuredFormat'] ) ? $place['structuredFormat'] : array();
						$items[] = self::found( $place['placeId'], isset( $parts['mainText']['text'] ) ? $parts['mainText']['text'] : $place['text']['text'], isset( $parts['secondaryText']['text'] ) ? $parts['secondaryText']['text'] : '' );
					}
				}
				return $items;
			}
			$error = is_wp_error( $response ) ? $response->get_error_message() : ( isset( $body['error']['message'] ) ? $body['error']['message'] : '' );
		}
		if ( 'new' !== $version ) {
			$response = wp_remote_get(
				'https://maps.googleapis.com/maps/api/place/autocomplete/json?' . http_build_query(
					array(
						'input' => $text,
						'types' => 'establishment',
						'key'   => $key,
					),
					'',
					'&',
					PHP_QUERY_RFC3986
				),
				array( 'timeout' => 12 )
			);
			$body     = json_decode( wp_remote_retrieve_body( $response ), true );
			$status   = isset( $body['status'] ) ? $body['status'] : '';
			if ( in_array( $status, array( 'OK', 'ZERO_RESULTS' ), true ) ) {
				$items = array();
				foreach ( $body['predictions'] as $place ) {
					$parts   = isset( $place['structured_formatting'] ) ? $place['structured_formatting'] : array();
					$items[] = self::found( $place['place_id'], isset( $parts['main_text'] ) ? $parts['main_text'] : $place['description'], isset( $parts['secondary_text'] ) ? $parts['secondary_text'] : '' );
				}
				return $items;
			}
			// The message about the newer API is the useful one.
			if ( '' === $error ) {
				$error = isset( $body['error_message'] ) ? $body['error_message'] : ( is_wp_error( $response ) ? $response->get_error_message() : $status );
			}
		}
		/* translators: %s: reason. */
		return new \WP_Error( 'bizreview_google', sprintf( __( 'Google did not accept the search: %s', 'bizreview' ), sanitize_text_field( $error ) ) );
	}

	/**
	 * One place of a search.
	 *
	 * @param string $id     Place ID.
	 * @param string $name   Name.
	 * @param string $detail Address.
	 * @return array
	 */
	private static function found( $id, $name, $detail ) {
		return array(
			'id'     => sanitize_text_field( $id ),
			'name'   => sanitize_text_field( $name ),
			'detail' => sanitize_text_field( $detail ),
		);
	}

	/**
	 * Reviews for a widget.
	 *
	 * @param array $source   Source.
	 * @param array $settings Widget settings.
	 * @return array|\WP_Error
	 */
	public function fetch( array $source, array $settings ) {
		$data = self::place( $source['account'] );
		if ( is_wp_error( $data ) ) {
			return $data;
		}
		$data = bizreview_prepare_reviews(
			$data,
			array(
				'hide_empty' => $settings['hide_empty'] ? 'yes' : 'no',
				'sort'       => $settings['sort'],
			)
		);

		$reviews = array();
		foreach ( isset( $data['reviews'] ) ? (array) $data['reviews'] : array() as $review ) {
			if ( (float) $review['rating'] < (float) $settings['min_rating'] ) {
				continue;
			}
			$notes = array();
			if ( ! empty( $review['translated'] ) ) {
				$notes[] = __( 'Translated by Google', 'bizreview' );
			}
			if ( ! empty( $review['visit_date'] ) ) {
				/* translators: %s: month and year of the visit. */
				$notes[] = sprintf( __( 'Visited in %s', 'bizreview' ), date_i18n( 'F Y', strtotime( $review['visit_date'] . '-15' ) ) );
			}
			$reviews[] = array(
				'author'     => (string) $review['author_name'],
				'author_url' => isset( $review['author_url'] ) ? $review['author_url'] : '',
				'avatar'     => isset( $review['profile_photo_url'] ) ? $review['profile_photo_url'] : '',
				'rating'     => (float) $review['rating'],
				'time'       => isset( $review['time'] ) ? (int) $review['time'] : 0,
				'date'       => isset( $review['relative_time_description'] ) ? $review['relative_time_description'] : '',
				'text'       => isset( $review['text'] ) ? (string) $review['text'] : '',
				'title'      => '',
				'platform'   => 'google',
				'url'        => isset( $review['review_url'] ) ? $review['review_url'] : '',
				'notes'      => $notes,
			);
		}

		return array(
			'business' => array(
				'name'      => isset( $data['name'] ) ? $data['name'] : '',
				'url'       => isset( $data['url'] ) ? $data['url'] : '',
				'address'   => isset( $data['formatted_address'] ) ? $data['formatted_address'] : '',
				'rating'    => isset( $data['rating'] ) ? (float) $data['rating'] : 0,
				'count'     => isset( $data['user_ratings_total'] ) ? (int) $data['user_ratings_total'] : 0,
				'write_url' => isset( $data['write_review_url'] ) ? $data['write_review_url'] : '',
			),
			'reviews'  => array_slice( Filter::apply( $reviews, $settings ), 0, $settings['limit'] ),
		);
	}

	/**
	 * Address where a customer can write a review.
	 *
	 * @param array $source Source.
	 * @return string
	 */
	public function review_link( array $source ) {
		return 'https://search.google.com/local/writereview?placeid=' . rawurlencode( $source['account'] );
	}
}
