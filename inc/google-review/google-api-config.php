<?php
/**
 * Google Places client.
 *
 * Talks to the Places API (New) and, for keys created before Google closed
 * the legacy API to new projects, to the legacy Places API. Both responses are
 * returned in the legacy "result" shape that every template has always used:
 *
 *   name, rating, user_ratings_total, url, icon, formatted_address,
 *   formatted_phone_number, place_id, write_review_url,
 *   reviews[] => author_name, author_url, profile_photo_url, rating,
 *                relative_time_description, text, time
 *
 * @package BizReview
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class BizReview_Google_API {

	const NEW_ENDPOINT    = 'https://places.googleapis.com/v1/places/';
	const LEGACY_ENDPOINT = 'https://maps.googleapis.com/maps/api/place/details/json';

	/**
	 * Option that remembers which API last worked in "auto" mode, so a key
	 * that only has one of the two APIs enabled does not pay for a failing
	 * request on every refresh.
	 */
	const DETECTED_OPTION = 'bizreview_api_detected';

	/** @var string */
	private $apikey;

	/** @var string */
	public $placeId;

	/** @var string auto|new|legacy */
	private $version;

	/** @var string */
	private $language;

	/** @var string */
	private $last_error = '';

	/** @var string Which API produced the data: new|legacy|cache. */
	private $source = '';

	/**
	 * Show reviews as they were written, not Google's translation.
	 *
	 * @var bool
	 */
	private $original;

	/**
	 * @param array $args apikey, placeid and optionally api_version, language, review_text.
	 */
	public function __construct( array $args ) {
		$this->apikey   = isset( $args['apikey'] ) ? trim( (string) $args['apikey'] ) : '';
		$this->placeId  = isset( $args['placeid'] ) ? trim( (string) $args['placeid'] ) : '';
		$this->version  = isset( $args['api_version'] ) && in_array( $args['api_version'], array( 'auto', 'new', 'legacy' ), true ) ? $args['api_version'] : 'auto';
		$this->language = isset( $args['language'] ) ? (string) $args['language'] : '';
		$this->original = 'translated' !== ( isset( $args['review_text'] ) ? $args['review_text'] : bizreview_get_option( 'review_text', 'original' ) );
		// Google answers in English when it is not told a language.
		if ( '' === $this->language && preg_match( '/^[a-z]{2,3}(_[A-Z]{2})?/', get_locale(), $locale ) ) {
			$this->language = str_replace( '_', '-', $locale[0] );
		}
	}

	/**
	 * Kept for backward compatibility with code that called it directly.
	 *
	 * @return string Legacy request URL (without the key).
	 */
	public function api_url() {
		return add_query_arg( array( 'placeid' => rawurlencode( $this->placeId ) ), self::LEGACY_ENDPOINT );
	}

	/**
	 * Message describing why the last request returned no data.
	 *
	 * @return string
	 */
	public function get_last_error() {
		return $this->last_error;
	}

	/**
	 * Which API the data came from (new, legacy) or "cache".
	 *
	 * @return string
	 */
	public function get_source() {
		return $this->source;
	}

	/**
	 * Place details with reviews, from cache when possible.
	 *
	 * @param bool $force Skip the cache (used by the admin connection test).
	 * @return array Legacy-shaped result, or an empty array on failure.
	 */
	public function get_place_data( $force = false ) {
		if ( '' === $this->apikey ) {
			$this->last_error = __( 'No Google API key has been saved.', 'bizreview' );
			return array();
		}
		if ( '' === $this->placeId ) {
			$this->last_error = __( 'No Place ID was given and no global Place ID has been saved.', 'bizreview' );
			return array();
		}

		$cache_key = 'bizreview_gp_' . md5( $this->placeId . '|' . $this->apikey . '|' . $this->version . '|' . $this->language . ( $this->original ? '|original' : '' ) );

		if ( ! $force ) {
			$cached = get_transient( $cache_key );
			if ( is_array( $cached ) && ! empty( $cached ) ) {
				$this->source = 'cache';
				return $cached;
			}
			// A recent failure is cached briefly so a broken key or quota
			// problem does not trigger an API call on every page view.
			$error = get_transient( $cache_key . '_err' );
			if ( is_string( $error ) && '' !== $error ) {
				$this->last_error = $error;
				return array();
			}
		}

		$result = $this->fetch();

		if ( empty( $result ) ) {
			set_transient( $cache_key . '_err', $this->last_error, 10 * MINUTE_IN_SECONDS );
			$this->track_key( $cache_key );
			return array();
		}

		$hours = (int) bizreview_get_option( 'cache_hours', 6 );
		$ttl   = (int) apply_filters( 'bizreview_google_cache_ttl', max( 1, $hours ) * HOUR_IN_SECONDS, $this->placeId );
		set_transient( $cache_key, $result, $ttl );
		delete_transient( $cache_key . '_err' );
		$this->track_key( $cache_key );

		return $result;
	}

	/**
	 * Request the place from the configured API, with fallback in auto mode.
	 *
	 * @return array
	 */
	private function fetch() {
		if ( 'new' === $this->version ) {
			return $this->fetch_new();
		}
		if ( 'legacy' === $this->version ) {
			return $this->fetch_legacy();
		}

		$order = ( 'legacy' === get_option( self::DETECTED_OPTION ) ) ? array( 'legacy', 'new' ) : array( 'new', 'legacy' );
		$errors = array();
		foreach ( $order as $api ) {
			$result = ( 'new' === $api ) ? $this->fetch_new() : $this->fetch_legacy();
			if ( ! empty( $result ) ) {
				if ( get_option( self::DETECTED_OPTION ) !== $api ) {
					update_option( self::DETECTED_OPTION, $api, false );
				}
				return $result;
			}
			$errors[] = $this->last_error;
		}
		$this->last_error = implode( ' ', array_unique( array_filter( $errors ) ) );
		return array();
	}

	/**
	 * Places API (New): GET places/{id} with a field mask.
	 *
	 * @return array
	 */
	private function fetch_new() {
		$fields = array(
			'id',
			'displayName',
			'rating',
			'userRatingCount',
			'reviews',
			'googleMapsUri',
			'formattedAddress',
			'nationalPhoneNumber',
			'iconMaskBaseUri',
		);

		$url = self::NEW_ENDPOINT . rawurlencode( $this->placeId );
		if ( '' !== $this->language ) {
			$url = add_query_arg( 'languageCode', rawurlencode( $this->language ), $url );
		}

		$response = wp_remote_get(
			$url,
			array(
				'timeout' => 15,
				'headers' => array(
					'X-Goog-Api-Key'   => $this->apikey,
					'X-Goog-FieldMask' => implode( ',', $fields ),
					'Referer'          => home_url( '/' ),
				),
			)
		);

		$body = $this->decode( $response );
		if ( null === $body ) {
			return array();
		}
		if ( isset( $body['error'] ) ) {
			$this->last_error = sprintf(
				/* translators: %s: error message returned by Google. */
				__( 'Places API (New): %s', 'bizreview' ),
				isset( $body['error']['message'] ) ? $body['error']['message'] : __( 'unknown error', 'bizreview' )
			);
			return array();
		}
		if ( empty( $body['id'] ) && empty( $body['displayName'] ) ) {
			$this->last_error = __( 'Places API (New) returned no place for this Place ID.', 'bizreview' );
			return array();
		}

		$this->source = 'new';
		return $this->normalize_new( $body );
	}

	/**
	 * Legacy Places API: place/details/json.
	 *
	 * @return array
	 */
	private function fetch_legacy() {
		$args = array(
			'placeid' => rawurlencode( $this->placeId ),
			'fields'  => 'place_id,name,rating,reviews,url,icon,formatted_address,formatted_phone_number,user_ratings_total',
			'key'     => rawurlencode( $this->apikey ),
		);
		if ( '' !== $this->language ) {
			$args['language'] = rawurlencode( $this->language );
		}
		if ( $this->original ) {
			$args['reviews_no_translations'] = 'true';
		}

		$response = wp_remote_get(
			add_query_arg( $args, self::LEGACY_ENDPOINT ),
			array(
				'timeout' => 15,
				'headers' => array( 'Referer' => home_url( '/' ) ),
			)
		);

		$body = $this->decode( $response );
		if ( null === $body ) {
			return array();
		}
		if ( empty( $body['result'] ) || ! is_array( $body['result'] ) ) {
			$status           = isset( $body['status'] ) ? $body['status'] : 'UNKNOWN_ERROR';
			$message          = isset( $body['error_message'] ) ? ' ' . $body['error_message'] : '';
			$this->last_error = sprintf(
				/* translators: 1: status code returned by Google, 2: error message. */
				__( 'Places API (Legacy): %1$s.%2$s', 'bizreview' ),
				$status,
				$message
			);
			return array();
		}

		$this->source = 'legacy';
		$result       = $body['result'];
		if ( empty( $result['place_id'] ) ) {
			$result['place_id'] = $this->placeId;
		}
		$result['write_review_url'] = $this->write_review_url( $result['place_id'] );
		return $result;
	}

	/**
	 * Decode a JSON HTTP response, recording transport errors.
	 *
	 * @param array|WP_Error $response wp_remote_get() result.
	 * @return array|null
	 */
	private function decode( $response ) {
		if ( is_wp_error( $response ) ) {
			$this->last_error = $response->get_error_message();
			return null;
		}
		$body = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( ! is_array( $body ) ) {
			$this->last_error = sprintf(
				/* translators: %d: HTTP status code. */
				__( 'Google returned an unreadable response (HTTP %d).', 'bizreview' ),
				(int) wp_remote_retrieve_response_code( $response )
			);
			return null;
		}
		return $body;
	}

	/**
	 * Map a Places API (New) place onto the legacy result shape.
	 *
	 * @param array $place Place resource.
	 * @return array
	 */
	private function normalize_new( array $place ) {
		$place_id = ! empty( $place['id'] ) ? $place['id'] : $this->placeId;
		$result   = array(
			'place_id'               => $place_id,
			'name'                   => isset( $place['displayName']['text'] ) ? $place['displayName']['text'] : '',
			'rating'                 => isset( $place['rating'] ) ? round( (float) $place['rating'], 1 ) : '',
			'user_ratings_total'     => isset( $place['userRatingCount'] ) ? (int) $place['userRatingCount'] : 0,
			'url'                    => isset( $place['googleMapsUri'] ) ? $place['googleMapsUri'] : '',
			'formatted_address'      => isset( $place['formattedAddress'] ) ? $place['formattedAddress'] : '',
			'formatted_phone_number' => isset( $place['nationalPhoneNumber'] ) ? $place['nationalPhoneNumber'] : '',
			'icon'                   => ! empty( $place['iconMaskBaseUri'] ) ? $place['iconMaskBaseUri'] . '.png' : '',
			'write_review_url'       => $this->write_review_url( $place_id ),
			'reviews'                => array(),
		);

		if ( ! empty( $place['reviews'] ) && is_array( $place['reviews'] ) ) {
			foreach ( $place['reviews'] as $review ) {
				$text = '';
				if ( $this->original && isset( $review['originalText']['text'] ) ) {
					$text = $review['originalText']['text'];
				} elseif ( isset( $review['text']['text'] ) ) {
					$text = $review['text']['text'];
				} elseif ( isset( $review['originalText']['text'] ) ) {
					$text = $review['originalText']['text'];
				}
				$author              = isset( $review['authorAttribution'] ) ? $review['authorAttribution'] : array();
				$result['reviews'][] = array(
					'author_name'               => isset( $author['displayName'] ) ? $author['displayName'] : '',
					'author_url'                => isset( $author['uri'] ) ? $author['uri'] : '',
					'profile_photo_url'         => isset( $author['photoUri'] ) ? $author['photoUri'] : '',
					'rating'                    => isset( $review['rating'] ) ? (int) $review['rating'] : 0,
					'relative_time_description' => isset( $review['relativePublishTimeDescription'] ) ? $review['relativePublishTimeDescription'] : '',
					'text'                      => $text,
					'time'                      => ! empty( $review['publishTime'] ) ? (int) strtotime( $review['publishTime'] ) : 0,
				);
			}
		}

		return $result;
	}

	/**
	 * Google's "write a review" link for a place.
	 *
	 * @param string $place_id Place ID.
	 * @return string
	 */
	private function write_review_url( $place_id ) {
		return 'https://search.google.com/local/writereview?placeid=' . rawurlencode( $place_id );
	}

	/**
	 * Remember a cache key so it can be flushed from the settings page.
	 *
	 * @param string $key Transient name.
	 * @return void
	 */
	private function track_key( $key ) {
		$keys = get_option( 'bizreview_cache_keys', array() );
		$keys = is_array( $keys ) ? $keys : array();
		if ( ! in_array( $key, $keys, true ) ) {
			$keys[] = $key;
			update_option( 'bizreview_cache_keys', array_slice( $keys, -200 ), false );
		}
	}
}
