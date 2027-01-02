<?php
/**
 * TikTok: public videos of the account that signed in (Display API).
 *
 * @package BizReview
 */

namespace ThemeAtelier\BizReview\Feeds;

use ThemeAtelier\BizReview\Connect\Service;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * TikTok.
 */
class TikTok extends Network {

	const API = 'https://open.tiktokapis.com/v2/';

	/**
	 * Id.
	 *
	 * @return string
	 */
	public function platform() {
		return 'tiktok';
	}

	/**
	 * Name.
	 *
	 * @return string
	 */
	public function label() {
		return 'TikTok';
	}

	/**
	 * Mark.
	 *
	 * @return array
	 */
	public function look() {
		return array(
			'color'  => '#111111',
			'letter' => 'T',
		);
	}

	/**
	 * Shape.
	 *
	 * @return string
	 */
	public function ratio() {
		return 'tall';
	}

	/**
	 * Only by signing in: a token lasts for hours.
	 *
	 * @return array[]
	 */
	public function ways() {
		return array(
			array(
				'id'     => 'signin',
				'title'  => __( 'With TikTok', 'bizreview' ),
				'note'   => __( 'Sign in', 'bizreview' ),
				'icon'   => 'signin',
				'app'    => 'tiktok',
				'points' => array(
					array( 'info', __( 'Works with every TikTok account.', 'bizreview' ) ),
					array( 'yes', __( 'Your profile and up to 60 of your newest public videos', 'bizreview' ) ),
					array( 'yes', __( 'Videos play on your page', 'bizreview' ) ),
					array( 'yes', __( 'Built in: no other plugin to install', 'bizreview' ) ),
					array( 'no', __( 'No private videos', 'bizreview' ) ),
				),
			),
		);
	}

	/**
	 * Not possible.
	 *
	 * @param array  $values Values.
	 * @param string $secret Secret.
	 * @return \WP_Error
	 */
	protected function find( array $values, $secret ) {
		return new \WP_Error( 'bizreview_source', __( 'Sign in with TikTok to connect your account.', 'bizreview' ) );
	}

	/**
	 * The account that signed in.
	 *
	 * @param array $tokens access_token, refresh_token, expires_in.
	 * @return array[]|\WP_Error
	 */
	public function choices( array $tokens ) {
		$user = $this->user( $tokens['access_token'] );
		return is_wp_error( $user ) ? $user : array(
			array(
				'id'       => sanitize_text_field( $user['open_id'] ),
				'name'     => sanitize_text_field( $user['display_name'] ),
				'detail'   => sanitize_text_field( isset( $user['username'] ) ? '@' . $user['username'] : '' ),
				'secret'   => wp_json_encode( self::pack( $tokens ) ),
				'settings' => array( 'way' => 'signin' ),
			),
		);
	}

	/**
	 * Tokens with the time the first one ends.
	 *
	 * @param array $tokens Tokens.
	 * @return array
	 */
	private static function pack( array $tokens ) {
		return array(
			'access'  => $tokens['access_token'],
			'refresh' => $tokens['refresh_token'],
			'until'   => time() + (int) $tokens['expires_in'],
		);
	}

	/**
	 * Access token that works now. TikTok gives a new refresh token each time
	 * and ends the old one, so only one request may ask at a time.
	 *
	 * @param string $account Account.
	 * @param string $secret  Tokens.
	 * @return string|\WP_Error
	 */
	private function access( $account, $secret ) {
		$tokens = json_decode( $secret, true );
		if ( empty( $tokens['refresh'] ) ) {
			return new \WP_Error( 'bizreview_source', __( 'Sign in with TikTok again.', 'bizreview' ) );
		}
		if ( $tokens['until'] > time() + 5 * MINUTE_IN_SECONDS ) {
			return $tokens['access'];
		}
		$lock = 'bizreview_tiktok_' . md5( $account );
		if ( get_transient( $lock ) ) {
			return new \WP_Error( 'bizreview_source', __( 'TikTok is being asked already. Please try again in a minute.', 'bizreview' ) );
		}
		set_transient( $lock, 1, MINUTE_IN_SECONDS );
		$new = Service::refresh( 'tiktok', $tokens['refresh'] );
		if ( ! is_wp_error( $new ) ) {
			$this->save_secret( $account, self::pack( $new ) );
		}
		delete_transient( $lock );
		if ( is_wp_error( $new ) ) {
			return 'ended' === $new->get_error_code() ? new \WP_Error( 'bizreview_source', __( 'TikTok has ended the access. Sign in again.', 'bizreview' ) ) : $new;
		}
		return $new['access_token'];
	}

	/**
	 * Profile.
	 *
	 * @param string $token Access token.
	 * @return array|\WP_Error
	 */
	private function user( $token ) {
		$head = array( 'Authorization' => 'Bearer ' . $token );
		$user = $this->json( self::API . 'user/info/?fields=open_id,avatar_url,display_name,username,profile_deep_link,bio_description,follower_count,video_count', $head );
		$user = is_wp_error( $user ) ? $this->json( self::API . 'user/info/?fields=open_id,avatar_url,display_name', $head ) : $user;
		if ( is_wp_error( $user ) ) {
			return $user;
		}
		return isset( $user['data']['user']['open_id'] ) ? $user['data']['user'] : new \WP_Error( 'bizreview_source', __( 'TikTok did not name the account.', 'bizreview' ) );
	}

	/**
	 * Load.
	 *
	 * @param string $account  Account.
	 * @param array  $settings Not used.
	 * @param string $secret   Tokens.
	 * @return array|\WP_Error
	 */
	protected function load( $account, array $settings, $secret ) {
		$token = $this->access( $account, $secret );
		if ( is_wp_error( $token ) ) {
			return $token;
		}
		$user = $this->user( $token );
		if ( is_wp_error( $user ) ) {
			return $user;
		}
		$url   = self::API . 'video/list/?fields=id,title,video_description,cover_image_url,share_url,create_time,like_count,comment_count,view_count';
		$body  = array( 'max_count' => 20 );
		$posts = array();
		for ( $i = 0; $i < 3; $i++ ) {
			$list = $this->json(
				$url,
				array(
					'Authorization' => 'Bearer ' . $token,
					'Content-Type'  => 'application/json',
				),
				wp_json_encode( $body )
			);
			if ( is_wp_error( $list ) ) {
				return $list;
			}
			$list = isset( $list['data'] ) ? $list['data'] : array();
			foreach ( isset( $list['videos'] ) ? (array) $list['videos'] : array() as $item ) {
				$id   = preg_replace( '/\D/', '', (string) $item['id'] );
				$text = ! empty( $item['video_description'] ) ? $item['video_description'] : ( isset( $item['title'] ) ? $item['title'] : '' );
				$posts[] = $this->post(
					array(
						'id'       => $id,
						'type'     => 'video',
						'text'     => self::text( $text ),
						'image'    => esc_url_raw( isset( $item['cover_image_url'] ) ? $item['cover_image_url'] : '' ),
						'url'      => esc_url_raw( isset( $item['share_url'] ) ? $item['share_url'] : '' ),
						'time'     => (int) $item['create_time'],
						'likes'    => isset( $item['like_count'] ) ? (int) $item['like_count'] : 0,
						'comments' => isset( $item['comment_count'] ) ? (int) $item['comment_count'] : 0,
						'views'    => isset( $item['view_count'] ) ? (int) $item['view_count'] : 0,
						'embed'    => 'https://www.tiktok.com/player/v1/' . $id,
					)
				);
			}
			if ( empty( $list['has_more'] ) || empty( $list['cursor'] ) ) {
				break;
			}
			$body['cursor'] = $list['cursor'];
		}
		$name = isset( $user['username'] ) ? $user['username'] : '';
		return array(
			'profile' => self::profile(
				array(
					'name'      => sanitize_text_field( $user['display_name'] ),
					'handle'    => sanitize_text_field( '' !== $name ? '@' . $name : '' ),
					'url'       => esc_url_raw( '' !== $name ? 'https://www.tiktok.com/@' . rawurlencode( $name ) : ( isset( $user['profile_deep_link'] ) ? $user['profile_deep_link'] : '' ) ),
					'avatar'    => esc_url_raw( isset( $user['avatar_url'] ) ? $user['avatar_url'] : '' ),
					'bio'       => self::text( isset( $user['bio_description'] ) ? $user['bio_description'] : '' ),
					'followers' => isset( $user['follower_count'] ) ? (int) $user['follower_count'] : 0,
					'posts'     => isset( $user['video_count'] ) ? (int) $user['video_count'] : 0,
				)
			),
			'posts'   => $posts,
		);
	}
}
