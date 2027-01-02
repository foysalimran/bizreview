<?php
/**
 * Instagram: posts of a business or creator account. It is read with the
 * access of the account itself (Unified login of Meta, or a token of the older
 * Instagram Login), or with that of the Facebook Page it is linked to
 * (Facebook Login). settings.via: "business", empty, "facebook".
 *
 * @package BizReview
 */

namespace ThemeAtelier\BizReview\Feeds;

use ThemeAtelier\BizReview\Core\Secret;
use ThemeAtelier\BizReview\Core\SourceStore;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Instagram.
 */
class Instagram extends Network {

	use Meta;

	const API = 'https://graph.instagram.com/';

	const LIST_OPTION = 'bizreview_instagram_pages';

	/**
	 * Id.
	 *
	 * @return string
	 */
	public function platform() {
		return 'instagram';
	}

	/**
	 * Name.
	 *
	 * @return string
	 */
	public function label() {
		return 'Instagram';
	}

	/**
	 * Mark.
	 *
	 * @return array
	 */
	public function look() {
		return array(
			'color'  => '#c13584',
			'letter' => 'I',
		);
	}

	/**
	 * Instagram has a window of its own, see InstagramRest.
	 *
	 * @return array[]
	 */
	public function ways() {
		return array();
	}

	/**
	 * How an account is connected.
	 *
	 * @param array $source Source.
	 * @return string
	 */
	public function kind( array $source ) {
		return self::by_page( $source ) ? __( 'Business Advanced', 'bizreview' ) : __( 'Business Basic', 'bizreview' );
	}

	/**
	 * Whether an account is read through its Facebook Page.
	 *
	 * @param array $source Source.
	 * @return bool
	 */
	public static function by_page( array $source ) {
		return isset( $source['settings']['via'] ) && 'facebook' === $source['settings']['via'];
	}

	/**
	 * Not used: accounts come from by_token() and choices().
	 *
	 * @param array  $values Values.
	 * @param string $secret Token.
	 * @return array|\WP_Error
	 */
	protected function find( array $values, $secret ) {
		return new \WP_Error( 'bizreview_source', __( 'Connect Instagram in its own window.', 'bizreview' ) );
	}

	/**
	 * Account of a token that was typed in.
	 *
	 * @param string $token Token of Instagram, or of Facebook.
	 * @param string $user  Instagram user id.
	 * @return array|\WP_Error As one of choices().
	 */
	public function by_token( $token, $user ) {
		// Tokens of Facebook begin with EAA, those of Instagram with IG.
		if ( 0 !== strpos( $token, 'EAA' ) ) {
			$list = $this->choices(
				array(
					'app'          => 'instagram',
					'access_token' => $token,
				)
			);
			if ( is_wp_error( $list ) ) {
				return $list;
			}
			$list[0]['settings']['way'] = 'token';
			return $list[0];
		}
		// The token of the Page lasts longer than that of a person.
		$list = $this->linked( $token, 'token' );
		foreach ( is_wp_error( $list ) ? array() : $list as $choice ) {
			if ( $choice['id'] === $user ) {
				return $choice;
			}
		}
		$me = $this->graph( rawurlencode( $user ), array( 'fields' => 'id,username' ), $token );
		if ( is_wp_error( $me ) ) {
			return $me;
		}
		if ( empty( $me['username'] ) ) {
			return new \WP_Error( 'bizreview_source', __( 'No Instagram account has this user ID.', 'bizreview' ) );
		}
		return array(
			'id'       => $user,
			'name'     => '@' . sanitize_text_field( $me['username'] ),
			'detail'   => '',
			'secret'   => self::pack( $token ),
			'settings' => array(
				'way' => 'token',
				'via' => 'facebook',
			),
		);
	}

	/**
	 * Keep the accounts of a Facebook sign-in, so more of them can be
	 * connected later. Encrypted, like every key.
	 *
	 * @param array[] $list As from choices().
	 * @return void
	 */
	public static function remember( array $list ) {
		update_option( self::LIST_OPTION, Secret::lock( wp_json_encode( $list ) ), false );
	}

	/**
	 * Accounts of the last Facebook sign-in.
	 *
	 * @return array[]
	 */
	public static function remembered() {
		$list = json_decode( Secret::unlock( get_option( self::LIST_OPTION, '' ) ), true );
		return is_array( $list ) ? $list : array();
	}

	/**
	 * When the last account that came through Facebook is gone, its list goes too.
	 *
	 * @return void
	 */
	public static function tidy() {
		foreach ( SourceStore::feeds() as $source ) {
			if ( 'feed_instagram' === $source['provider'] && self::by_page( $source ) ) {
				return;
			}
		}
		delete_option( self::LIST_OPTION );
	}

	/**
	 * The account that signed in, or those linked to the Pages of a person.
	 *
	 * @param array $tokens access_token, app.
	 * @return array[]|\WP_Error
	 */
	public function choices( array $tokens ) {
		if ( 'instagram_page' === $tokens['app'] ) {
			return $this->linked( $tokens['access_token'], 'facebook', $tokens );
		}
		// Tokens of Facebook begin with EAA, those of Instagram with IG.
		if ( 0 === strpos( $tokens['access_token'], 'EAA' ) ) {
			return $this->assigned( $tokens['access_token'] );
		}
		$me = $this->me( $tokens['access_token'] );
		return is_wp_error( $me ) ? $me : array(
			array(
				'id'       => self::id_of( $me ),
				'name'     => '@' . sanitize_text_field( $me['username'] ),
				'detail'   => sanitize_text_field( isset( $me['name'] ) ? $me['name'] : '' ),
				'secret'   => self::pack( $tokens['access_token'] ),
				'settings' => array( 'way' => 'instagram' ),
			),
		);
	}

	/**
	 * Accounts chosen in Unified login. The token is that of a business, so
	 * "me" would not be the account.
	 *
	 * @param string $token Token.
	 * @return array[]|\WP_Error As choices().
	 */
	private function assigned( $token ) {
		$answer = $this->graph(
			'me/assigned_instagram_accounts',
			array(
				'fields' => 'id,username',
				'limit'  => 50,
			),
			$token
		);
		if ( is_wp_error( $answer ) ) {
			return $answer;
		}
		$list = array();
		foreach ( isset( $answer['data'] ) ? (array) $answer['data'] : array() as $account ) {
			if ( isset( $account['id'], $account['username'] ) ) {
				$list[] = array(
					'id'       => (string) $account['id'],
					'name'     => '@' . sanitize_text_field( $account['username'] ),
					'detail'   => '',
					'secret'   => self::pack( $token ),
					'settings' => array(
						'way' => 'instagram',
						'via' => 'business',
					),
				);
			}
		}
		return $list ? $list : new \WP_Error( 'bizreview_source', __( 'No Instagram account was chosen. Sign in again and select your business or creator account.', 'bizreview' ) );
	}

	/**
	 * Accounts linked to Facebook Pages.
	 *
	 * @param string $token  Token of a person or a Page.
	 * @param string $way    Id of the way.
	 * @param array  $tokens Answer of the connection service, after a sign-in.
	 * @return array[]|\WP_Error As choices().
	 */
	private function linked( $token, $way, array $tokens = array() ) {
		$pages = $this->pages( $token, 'id,name,instagram_business_account{id,username,profile_picture_url}', $tokens );
		if ( is_wp_error( $pages ) ) {
			return $pages;
		}
		$list = array();
		foreach ( $pages as $page ) {
			if ( isset( $page['instagram_business_account']['id'], $page['instagram_business_account']['username'] ) ) {
				$list[] = array(
					'id'       => (string) $page['instagram_business_account']['id'],
					'name'     => '@' . sanitize_text_field( $page['instagram_business_account']['username'] ),
					/* translators: %s: name of a Facebook Page. */
					'detail'   => sprintf( __( 'Page: %s', 'bizreview' ), sanitize_text_field( $page['name'] ) ),
					'avatar'   => isset( $page['instagram_business_account']['profile_picture_url'] ) ? $page['instagram_business_account']['profile_picture_url'] : '',
					'secret'   => self::pack( $page['access_token'] ),
					'settings' => array(
						'way' => $way,
						'via' => 'facebook',
					),
				);
			}
		}
		return $list ? $list : new \WP_Error( 'bizreview_source', trim( __( 'No linked Instagram account was found. Link your business account to your Page in the settings of the Page, and tick both in the Facebook window.', 'bizreview' ) . ' ' . $this->notice() ) );
	}

	/**
	 * Id of the account in a profile.
	 *
	 * @param array $me Profile.
	 * @return string
	 */
	private static function id_of( array $me ) {
		return (string) ( isset( $me['user_id'] ) ? $me['user_id'] : $me['id'] );
	}

	/**
	 * Token with the time it was made.
	 *
	 * @param string $token Token.
	 * @return string
	 */
	private static function pack( $token ) {
		return wp_json_encode(
			array(
				'token' => $token,
				'at'    => time(),
			)
		);
	}

	/**
	 * A token of the older Instagram Login lasts 60 days and is renewed every
	 * week. That of a Page or a business has no end.
	 *
	 * @param array $source Source.
	 * @return array
	 */
	public function keep_alive( array $source ) {
		$secret = json_decode( $source['secret'], true );
		if ( empty( $source['settings']['via'] ) && ! empty( $secret['token'] ) && $secret['at'] < time() - WEEK_IN_SECONDS ) {
			$new = $this->json( self::API . 'refresh_access_token?grant_type=ig_refresh_token&access_token=' . rawurlencode( $secret['token'] ) );
			if ( ! is_wp_error( $new ) && ! empty( $new['access_token'] ) ) {
				$source['secret'] = $this->save_secret( $source['account'], json_decode( self::pack( $new['access_token'] ), true ) );
			}
		}
		return $source;
	}

	/**
	 * Profile of a token.
	 *
	 * @param string $token Token.
	 * @return array|\WP_Error
	 */
	private function me( $token ) {
		$url = self::API . 'v27.0/me?access_token=' . rawurlencode( $token ) . '&fields=';
		$me  = $this->json( $url . 'user_id,username,name,profile_picture_url,followers_count,media_count,biography' );
		$me  = is_wp_error( $me ) ? $this->json( $url . 'user_id,username' ) : $me;
		if ( is_wp_error( $me ) ) {
			return $me;
		}
		$me = isset( $me['data'][0] ) ? $me['data'][0] : $me;
		return isset( $me['username'] ) ? $me : new \WP_Error( 'bizreview_source', __( 'Instagram did not name the account. Only business and creator accounts can be connected.', 'bizreview' ) );
	}

	/**
	 * Load.
	 *
	 * @param string $account  User id.
	 * @param array  $settings way, via.
	 * @param string $secret   Token and time.
	 * @return array|\WP_Error
	 */
	protected function load( $account, array $settings, $secret ) {
		$secret = json_decode( $secret, true );
		$token  = isset( $secret['token'] ) ? $secret['token'] : '';
		$linked = ! empty( $settings['via'] );
		$me     = $linked ? $this->graph( rawurlencode( $account ), array( 'fields' => 'id,username,name,profile_picture_url,followers_count,media_count,biography' ), $token ) : $this->me( $token );
		if ( is_wp_error( $me ) ) {
			return $me;
		}
		$ask = function ( $fields ) use ( $linked, $account, $token ) {
			return $linked
				? $this->graph(
					rawurlencode( $account ) . '/media',
					array(
						'fields' => $fields,
						'limit'  => 50,
					),
					$token
				)
				: $this->json( self::API . 'v27.0/me/media?limit=50&access_token=' . rawurlencode( $token ) . '&fields=' . $fields );
		};
		$base = 'id,media_type,media_url,thumbnail_url,permalink,timestamp';
		$more = ',like_count,comments_count,children{media_type,media_url,thumbnail_url}';
		// Not every account may read all of these.
		foreach ( array( $base . ',caption' . $more, $base . $more, $base ) as $fields ) {
			$list = $ask( $fields );
			if ( ! is_wp_error( $list ) ) {
				break;
			}
		}
		if ( is_wp_error( $list ) ) {
			return $list;
		}
		$name = sanitize_text_field( $me['username'] );
		return array(
			'profile' => self::profile(
				array(
					'name'      => sanitize_text_field( ! empty( $me['name'] ) ? $me['name'] : $name ),
					'handle'    => '@' . $name,
					'url'       => 'https://www.instagram.com/' . rawurlencode( $name ) . '/',
					'avatar'    => esc_url_raw( isset( $me['profile_picture_url'] ) ? $me['profile_picture_url'] : '' ),
					'bio'       => self::text( isset( $me['biography'] ) ? $me['biography'] : '' ),
					'followers' => isset( $me['followers_count'] ) ? (int) $me['followers_count'] : 0,
					'posts'     => isset( $me['media_count'] ) ? (int) $me['media_count'] : 0,
				)
			),
			'posts'   => $this->posts( $list ),
		);
	}

	/**
	 * Posts of an answer.
	 *
	 * @param array $list Answer with "data".
	 * @return array[]
	 */
	protected function posts( array $list ) {
		$posts = array();
		foreach ( isset( $list['data'] ) ? (array) $list['data'] : array() as $item ) {
			$file  = isset( $item['media_url'] ) ? $item['media_url'] : '';
			$thumb = isset( $item['thumbnail_url'] ) ? $item['thumbnail_url'] : '';
			$video = 'VIDEO' === $item['media_type'];
			$more  = array();
			foreach ( isset( $item['children']['data'] ) ? (array) $item['children']['data'] : array() as $child ) {
				$film  = isset( $child['media_type'] ) && 'VIDEO' === $child['media_type'];
				$photo = $film ? ( isset( $child['thumbnail_url'] ) ? $child['thumbnail_url'] : '' ) : ( isset( $child['media_url'] ) ? $child['media_url'] : '' );
				if ( '' !== $photo ) {
					$more[] = esc_url_raw( $photo );
				}
			}
			$posts[] = $this->post(
				array(
					'id'       => sanitize_text_field( $item['id'] ),
					'type'     => $video ? 'video' : ( 'CAROUSEL_ALBUM' === $item['media_type'] ? 'album' : 'image' ),
					'text'     => self::text( isset( $item['caption'] ) ? $item['caption'] : '' ),
					'image'    => esc_url_raw( $video ? $thumb : ( $thumb ? $thumb : ( $more && ( '' === $file || preg_match( '/\.mp4/', $file ) ) ? $more[0] : $file ) ) ),
					'video'    => esc_url_raw( $video ? $file : '' ),
					'url'      => esc_url_raw( isset( $item['permalink'] ) ? $item['permalink'] : '' ),
					'time'     => isset( $item['timestamp'] ) ? (int) strtotime( $item['timestamp'] ) : 0,
					'likes'    => isset( $item['like_count'] ) ? (int) $item['like_count'] : 0,
					'comments' => isset( $item['comments_count'] ) ? (int) $item['comments_count'] : 0,
					'more'     => $more,
				)
			);
		}
		return $posts;
	}
}
