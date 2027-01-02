<?php
/**
 * Google, for the owner of the business: every review through the Business
 * Profile API, after signing in with Google.
 *
 * Google allows keeping this content for up to 30 days. It is kept for a day
 * and a half and loaded again twice a day.
 *
 * @package BizReview
 */

namespace ThemeAtelier\BizReview\Sources;

use ThemeAtelier\BizReview\Connect\Service;
use ThemeAtelier\BizReview\Core\SourceStore;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Google Business Profile.
 */
class GoogleBusiness extends Remote {

	const ID       = 'google_business';
	const CRON     = 'bizreview_google_refresh';
	const ACCOUNTS = 'https://mybusinessaccountmanagement.googleapis.com/v1/accounts';
	const PLACES   = 'https://mybusinessbusinessinformation.googleapis.com/v1/';
	const REVIEWS  = 'https://mybusiness.googleapis.com/v4/';
	const PAGES    = 6;

	/**
	 * Hook in.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( self::CRON, array( __CLASS__, 'refresh_all' ) );
		add_action( 'admin_init', array( __CLASS__, 'schedule' ) );
	}

	/**
	 * Name.
	 *
	 * @return string
	 */
	public function label() {
		return __( 'Google', 'bizreview' );
	}

	/**
	 * Sign-in it needs.
	 *
	 * @return string
	 */
	public function sign_in() {
		return 'google';
	}

	/**
	 * Rules. Google's reviewers are shown with the name they chose.
	 *
	 * @return array
	 */
	public function rules() {
		return array( 'names' => false ) + parent::rules();
	}

	/**
	 * How long an answer is kept.
	 *
	 * @return int
	 */
	protected function ttl() {
		return 36 * HOUR_IN_SECONDS;
	}

	/**
	 * It is connected by signing in, not with a form.
	 *
	 * @param array $values Values.
	 * @return \WP_Error
	 */
	protected function account( array $values ) {
		unset( $values );
		return new \WP_Error( 'bizreview_source', __( 'Sign in with Google to connect your business.', 'bizreview' ) );
	}

	/**
	 * Locations of the person who signed in.
	 *
	 * @param array $tokens access_token, refresh_token, expires_in.
	 * @return array[]|\WP_Error
	 */
	public function choices( array $tokens ) {
		Service::remember_access( $tokens['refresh_token'], $tokens );
		$list     = array();
		$accounts = $this->pages( self::ACCOUNTS, array( 'pageSize' => 20 ), 'accounts', $tokens['access_token'], 5 );
		if ( is_wp_error( $accounts ) ) {
			return $accounts;
		}
		$error = null;
		foreach ( $accounts as $account ) {
			$locations = $this->pages(
				self::PLACES . $account['name'] . '/locations',
				array(
					'readMask' => 'name,title,storefrontAddress,metadata',
					'pageSize' => 100,
				),
				'locations',
				$tokens['access_token'],
				5
			);
			if ( is_wp_error( $locations ) ) {
				$error = $locations;
				continue;
			}
			foreach ( $locations as $location ) {
				$address = isset( $location['storefrontAddress'] ) ? $location['storefrontAddress'] : array();
				$lines   = isset( $address['addressLines'] ) ? (array) $address['addressLines'] : array();
				$city    = isset( $address['locality'] ) ? $address['locality'] : '';
				$meta    = isset( $location['metadata'] ) ? $location['metadata'] : array();
				$text    = sanitize_text_field( implode( ', ', array_filter( array_merge( $lines, array( $city ) ) ) ) );
				$name    = sanitize_text_field( isset( $location['title'] ) ? $location['title'] : '' );
				// A location can be reached through a group and its owner. One is enough.
				$list[ $location['name'] ] = array(
					'id'       => $account['name'] . '/' . $location['name'],
					'name'     => $name,
					'detail'   => $text,
					'secret'   => $tokens['refresh_token'],
					'settings' => array(
						'name'    => $name,
						'address' => $text,
						'url'     => esc_url_raw( isset( $meta['mapsUri'] ) ? $meta['mapsUri'] : '' ),
						'write'   => esc_url_raw( isset( $meta['newReviewUri'] ) ? $meta['newReviewUri'] : '' ),
					),
				);
			}
		}
		if ( ! $list ) {
			return $error ? $error : new \WP_Error( 'bizreview_source', __( 'This Google account manages no business. Sign in with the account that owns your Business Profile.', 'bizreview' ) );
		}
		return array_values( $list );
	}

	/**
	 * Load the reviews, the newest first.
	 *
	 * @param string $account  accounts/1/locations/2.
	 * @param array  $settings Saved facts about the location.
	 * @param string $secret   Refresh token.
	 * @return array|\WP_Error
	 */
	protected function load( $account, array $settings, $secret ) {
		$token = Service::google_token( $secret );
		if ( is_wp_error( $token ) ) {
			return $token;
		}
		$first = array();
		$items = $this->pages(
			self::REVIEWS . $account . '/reviews',
			array(
				'pageSize' => 50,
				'orderBy'  => 'updateTime desc',
			),
			'reviews',
			$token,
			self::PAGES,
			$first
		);
		if ( is_wp_error( $items ) ) {
			return $items;
		}
		$stars    = array_flip( array( '', 'ONE', 'TWO', 'THREE', 'FOUR', 'FIVE' ) );
		$settings = $settings + array(
			'name'    => '',
			'address' => '',
			'url'     => '',
			'write'   => '',
		);
		$reviews  = array();
		foreach ( $items as $item ) {
			$person    = isset( $item['reviewer'] ) ? $item['reviewer'] : array();
			$rating    = isset( $item['starRating'] ) ? $item['starRating'] : '';
			$reply     = isset( $item['reviewReply'] ) ? $item['reviewReply'] : array();
			$rejected  = isset( $reply['reviewReplyState'] ) && in_array( $reply['reviewReplyState'], array( 'PENDING', 'REJECTED' ), true );
			$reviews[] = self::review(
				array(
					'author'   => sanitize_text_field( ! empty( $person['displayName'] ) ? $person['displayName'] : __( 'A Google user', 'bizreview' ) ),
					'avatar'   => esc_url_raw( isset( $person['profilePhotoUrl'] ) ? $person['profilePhotoUrl'] : '' ),
					'rating'   => isset( $stars[ $rating ] ) ? (float) $stars[ $rating ] : 0,
					'time'     => isset( $item['createTime'] ) ? (int) strtotime( $item['createTime'] ) : 0,
					'text'     => self::original( isset( $item['comment'] ) ? $item['comment'] : '' ),
					'reply'    => $rejected || empty( $reply['comment'] ) ? '' : self::original( $reply['comment'] ),
					'platform' => 'google',
					'url'      => $settings['url'],
				)
			);
		}
		// Google orders by the last change; an old review that was edited is still old.
		usort(
			$reviews,
			static function ( $a, $b ) {
				return $b['time'] <=> $a['time'];
			}
		);
		return array(
			'business' => self::business(
				array(
					'name'      => $settings['name'],
					'address'   => $settings['address'],
					'url'       => $settings['url'],
					'write_url' => $settings['write'],
					'rating'    => isset( $first['averageRating'] ) ? round( (float) $first['averageRating'], 1 ) : 0,
					'count'     => isset( $first['totalReviewCount'] ) ? (int) $first['totalReviewCount'] : count( $reviews ),
				)
			),
			'reviews'  => $reviews,
		);
	}

	/**
	 * What the person wrote. Google puts its own translation next to it.
	 *
	 * @param string $text Text.
	 * @return string
	 */
	private static function original( $text ) {
		$text = (string) $text;
		if ( false !== strpos( $text, '(Original)' ) ) {
			$text = substr( $text, strpos( $text, '(Original)' ) + 10 );
		} elseif ( strpos( $text, '(Translated by Google)' ) > 0 ) {
			$text = substr( $text, 0, strpos( $text, '(Translated by Google)' ) );
		}
		return trim( sanitize_textarea_field( $text ) );
	}

	/**
	 * Read a list that comes in pages.
	 *
	 * @param string $url   Address.
	 * @param array  $args  Query.
	 * @param string $key   Name of the list.
	 * @param string $token Access token.
	 * @param int    $most  Pages at most.
	 * @param array  $first Receives the first answer.
	 * @return array[]|\WP_Error
	 */
	private function pages( $url, array $args, $key, $token, $most, &$first = array() ) {
		$list = array();
		for ( $i = 0; $i < $most; $i++ ) {
			$answer = $this->json( $url . '?' . http_build_query( $args, '', '&', PHP_QUERY_RFC3986 ), array( 'Authorization' => 'Bearer ' . $token ) );
			if ( is_wp_error( $answer ) ) {
				return $answer;
			}
			$first = $i ? $first : $answer;
			$list  = array_merge( $list, isset( $answer[ $key ] ) ? (array) $answer[ $key ] : array() );
			if ( empty( $answer['nextPageToken'] ) ) {
				break;
			}
			$args['pageToken'] = $answer['nextPageToken'];
		}
		return $list;
	}

	/**
	 * Address where a customer can write a review.
	 *
	 * @param array $source Source.
	 * @return string
	 */
	public function review_link( array $source ) {
		return isset( $source['settings']['write'] ) ? (string) $source['settings']['write'] : '';
	}

	/**
	 * Load the reviews in the background while a location is connected. Asked
	 * in the admin too, because deactivating the plugin ends the job.
	 *
	 * @return void
	 */
	public static function schedule() {
		if ( ! wp_next_scheduled( self::CRON ) && in_array( self::ID, array_column( SourceStore::all(), 'provider' ), true ) ) {
			wp_schedule_event( time() + 12 * HOUR_IN_SECONDS, 'twicedaily', self::CRON );
		}
	}

	/**
	 * Load every connected location again, so that no visitor waits for it.
	 *
	 * @return void
	 */
	public static function refresh_all() {
		$any = false;
		foreach ( SourceStore::all() as $source ) {
			if ( self::ID === $source['provider'] ) {
				$any = true;
				Registry::get( self::ID )->renew( $source );
			}
		}
		if ( ! $any ) {
			wp_clear_scheduled_hook( self::CRON );
		}
	}
}
