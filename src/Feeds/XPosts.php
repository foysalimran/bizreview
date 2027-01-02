<?php
/**
 * X (Twitter): posts of any public account, with the site's own access. X
 * charges for every post it hands out, so they are loaded once a day.
 *
 * @package BizReview
 */

namespace ThemeAtelier\BizReview\Feeds;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * X.
 */
class XPosts extends Network {

	const API = 'https://api.x.com/2/users/';

	const SHARES_SECRET = true;

	/**
	 * Id.
	 *
	 * @return string
	 */
	public function platform() {
		return 'x';
	}

	/**
	 * Name.
	 *
	 * @return string
	 */
	public function label() {
		return 'X';
	}

	/**
	 * Mark.
	 *
	 * @return array
	 */
	public function look() {
		return array(
			'color'  => '#000000',
			'letter' => 'X',
		);
	}

	/**
	 * Within a day (UTC) X charges for the same post once.
	 *
	 * @return int
	 */
	protected function every() {
		return DAY_IN_SECONDS;
	}

	/**
	 * With a token of the site's own app.
	 *
	 * @return array[]
	 */
	public function ways() {
		return array(
			array(
				'id'     => 'token',
				'title'  => __( 'Bearer token', 'bizreview' ),
				'note'   => __( 'From your own app', 'bizreview' ),
				'icon'   => 'token',
				'points' => array(
					array( 'info', __( 'X charges you for reading posts: $0.005 for each post or picture, and $0.01 for the profile (December 2026). 10 posts, loaded once a day, cost about $2 to $4 a month.', 'bizreview' ) ),
					array( 'yes', __( 'Posts and pictures of any public account', 'bizreview' ) ),
					array( 'no', __( 'No replies and no reposts', 'bizreview' ) ),
				),
				'fields' => array(
					array(
						'id'          => 'username',
						'label'       => __( 'Username', 'bizreview' ),
						'placeholder' => '@yourname',
					),
					array(
						'id'        => 'token',
						'label'     => __( 'Bearer token', 'bizreview' ),
						'help'      => __( 'In the developer console of X: create an app, buy credits, and copy the bearer token under “Keys and tokens”.', 'bizreview' ),
						'link'      => 'https://console.x.com/',
						'link_text' => __( 'Open the console', 'bizreview' ),
						'secret'    => true,
					),
					array(
						'id'      => 'count',
						'label'   => __( 'Posts to load each day', 'bizreview' ),
						'default' => '10',
						'options' => array(
							'5'  => '5',
							'10' => '10',
							'20' => '20',
							'50' => '50',
						),
					),
				),
			),
		);
	}

	/**
	 * Account of a username.
	 *
	 * @param array  $values Values.
	 * @param string $secret Token.
	 * @return array|\WP_Error
	 */
	protected function find( array $values, $secret ) {
		$name = preg_replace( '#^(?:(?:https?://)?(?:www\.|mobile\.)?(?:x|twitter)\.com/)?@?|[/?].*$#i', '', $values['username'] );
		if ( ! preg_match( '/^\w{1,20}$/', $name ) ) {
			return new \WP_Error( 'bizreview_source', __( 'Enter the username of an account, for example @yourname', 'bizreview' ) );
		}
		$user = $this->ask( 'by/username/' . $name, $secret );
		if ( is_wp_error( $user ) ) {
			return $user;
		}
		if ( empty( $user['data']['id'] ) ) {
			return new \WP_Error( 'bizreview_source', __( 'X does not know this account.', 'bizreview' ) );
		}
		return array(
			'account'  => sanitize_text_field( $user['data']['id'] ),
			'settings' => array(
				'way'   => $values['way'],
				'count' => min( 50, max( 5, (int) $values['count'] ) ),
			),
		);
	}

	/**
	 * Ask X.
	 *
	 * @param string $path  Path with query.
	 * @param string $token Token.
	 * @return array|\WP_Error
	 */
	private function ask( $path, $token ) {
		return $this->json( self::API . $path, array( 'Authorization' => 'Bearer ' . $token ) );
	}

	/**
	 * Load.
	 *
	 * @param string $account  User id.
	 * @param array  $settings count.
	 * @param string $secret   Token.
	 * @return array|\WP_Error
	 */
	protected function load( $account, array $settings, $secret ) {
		$user = $this->ask( rawurlencode( $account ) . '?user.fields=description,profile_image_url,public_metrics', $secret );
		if ( is_wp_error( $user ) ) {
			return $user;
		}
		if ( empty( $user['data']['username'] ) ) {
			return new \WP_Error( 'bizreview_source', __( 'X does not know this account.', 'bizreview' ) );
		}
		$user   = $user['data'];
		$path   = rawurlencode( $account ) . '/tweets?max_results=' . ( isset( $settings['count'] ) ? (int) $settings['count'] : 10 )
			. '&exclude=replies,retweets&expansions=attachments.media_keys&media.fields=type,url,preview_image_url';
		$fields = 'created_at,public_metrics,entities,attachments';
		$list   = $this->ask( $path . '&post.fields=' . $fields, $secret );
		// The older name of the same parameter.
		$list = is_wp_error( $list ) && false !== strpos( $list->get_error_message(), 'post.fields' ) ? $this->ask( $path . '&tweet.fields=' . $fields, $secret ) : $list;
		if ( is_wp_error( $list ) ) {
			return $list;
		}
		$media  = array_column( isset( $list['includes']['media'] ) ? (array) $list['includes']['media'] : array(), null, 'media_key' );
		$url    = 'https://x.com/' . rawurlencode( $user['username'] );
		$author = array(
			'name'   => sanitize_text_field( html_entity_decode( $user['name'], ENT_QUOTES, 'UTF-8' ) ),
			'handle' => '@' . sanitize_text_field( $user['username'] ),
			'url'    => $url,
			'avatar' => esc_url_raw( isset( $user['profile_image_url'] ) ? str_replace( '_normal.', '_bigger.', $user['profile_image_url'] ) : '' ),
		);
		$posts  = array();
		foreach ( isset( $list['data'] ) ? (array) $list['data'] : array() as $item ) {
			$files = array();
			$video = false;
			foreach ( isset( $item['attachments']['media_keys'] ) ? (array) $item['attachments']['media_keys'] : array() as $key ) {
				$file = isset( $media[ $key ] ) ? $media[ $key ] : array();
				$link = isset( $file['url'] ) && 'photo' === $file['type'] ? $file['url'] : ( isset( $file['preview_image_url'] ) ? $file['preview_image_url'] : '' );
				if ( '' !== $link ) {
					$files[] = esc_url_raw( $link );
					$video   = $video || 'photo' !== $file['type'];
				}
			}
			// X wants its short links to be used, but the readable address shown.
			$text  = (string) $item['text'];
			$links = array();
			foreach ( isset( $item['entities']['urls'] ) ? (array) $item['entities']['urls'] : array() as $entity ) {
				if ( ! empty( $entity['media_key'] ) ) {
					// The link of the picture that is shown anyway.
					$text = str_replace( $entity['url'], '', $text );
				} elseif ( isset( $entity['url'], $entity['display_url'] ) ) {
					$links[ $entity['url'] ] = sanitize_text_field( $entity['display_url'] );
				}
			}
			$n       = isset( $item['public_metrics'] ) ? (array) $item['public_metrics'] : array();
			$id      = sanitize_text_field( $item['id'] );
			$posts[] = $this->post(
				array(
					'id'       => $id,
					'type'     => $video ? 'video' : ( count( $files ) > 1 ? 'album' : ( $files ? 'image' : 'text' ) ),
					// The text comes with &lt; and &amp;, so nothing in it is mistaken for a tag.
					'text'     => html_entity_decode( self::text( $text ), ENT_QUOTES, 'UTF-8' ),
					'image'    => $files ? $files[0] : '',
					'url'      => $url . '/status/' . rawurlencode( $id ),
					'time'     => isset( $item['created_at'] ) ? (int) strtotime( $item['created_at'] ) : 0,
					'likes'    => isset( $n['like_count'] ) ? (int) $n['like_count'] : 0,
					'comments' => isset( $n['reply_count'] ) ? (int) $n['reply_count'] : 0,
					'more'     => $files,
					'author'   => $author,
					'links'    => $links,
				)
			);
		}
		return array(
			'profile' => self::profile(
				array(
					'bio'       => html_entity_decode( self::text( isset( $user['description'] ) ? $user['description'] : '' ), ENT_QUOTES, 'UTF-8' ),
					'followers' => isset( $user['public_metrics']['followers_count'] ) ? (int) $user['public_metrics']['followers_count'] : 0,
				) + $author
			),
			'posts'   => $posts,
		);
	}
}
