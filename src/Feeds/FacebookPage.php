<?php
/**
 * Facebook: posts of a Page.
 *
 * @package BizReview
 */

namespace ThemeAtelier\BizReview\Feeds;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Facebook Page.
 */
class FacebookPage extends Network {

	use Meta;

	/**
	 * Id.
	 *
	 * @return string
	 */
	public function platform() {
		return 'facebook';
	}

	/**
	 * Name.
	 *
	 * @return string
	 */
	public function label() {
		return 'Facebook';
	}

	/**
	 * Mark.
	 *
	 * @return array
	 */
	public function look() {
		return array(
			'color'  => '#0866ff',
			'letter' => 'f',
		);
	}

	/**
	 * By signing in, or with a token.
	 *
	 * @return array[]
	 */
	public function ways() {
		return array(
			array(
				'id'     => 'signin',
				'title'  => __( 'With Facebook', 'bizreview' ),
				'note'   => __( 'Recommended', 'bizreview' ),
				'icon'   => 'signin',
				'app'    => 'facebook',
				'points' => array(
					array( 'info', __( 'You need to manage the Facebook Page.', 'bizreview' ) ),
					array( 'yes', __( 'Posts, photos, albums and videos of your Pages', 'bizreview' ) ),
					array( 'yes', __( 'Several Pages in one go', 'bizreview' ) ),
					array( 'no', __( 'No personal profiles and no groups: Facebook does not allow it', 'bizreview' ) ),
				),
				'info'   => __( 'This only lets your website read your Pages. It cannot post, change or delete anything.', 'bizreview' ),
			),
			array(
				'id'     => 'token',
				'title'  => __( 'Access token', 'bizreview' ),
				'note'   => __( 'From your own app', 'bizreview' ),
				'icon'   => 'token',
				'fields' => self::token_fields( __( 'A long-lived token with pages_show_list, pages_read_engagement and pages_read_user_content.', 'bizreview' ) ),
			),
		);
	}

	/**
	 * Form for a token.
	 *
	 * @param string $help What the token has to allow.
	 * @return array[]
	 */
	protected static function token_fields( $help ) {
		return array(
			array(
				'id'        => 'token',
				'label'     => __( 'Access token', 'bizreview' ),
				'help'      => $help,
				'link'      => 'https://developers.facebook.com/docs/facebook-login/guides/access-tokens/get-long-lived/',
				'link_text' => __( 'How to get one', 'bizreview' ),
				'secret'    => true,
			),
			array(
				'id'       => 'page',
				'label'    => __( 'Page ID', 'bizreview' ),
				'help'     => __( 'Only needed when the token is for several Pages.', 'bizreview' ),
				'optional' => true,
			),
		);
	}

	/**
	 * Page of a token.
	 *
	 * @param array  $values Values.
	 * @param string $secret Token.
	 * @return array|\WP_Error
	 */
	protected function find( array $values, $secret ) {
		$wanted = $values['page'];
		if ( '' !== $wanted && ! preg_match( '/^[\w.-]+$/', $wanted ) ) {
			return new \WP_Error( 'bizreview_source', __( 'Enter the ID of your Page.', 'bizreview' ) );
		}
		$pages = $this->pages( $secret, 'id,name' );
		if ( is_wp_error( $pages ) && '' === $wanted ) {
			return $pages;
		}
		$found = array();
		foreach ( is_wp_error( $pages ) ? array() : $pages as $page ) {
			if ( '' === $wanted || $wanted === $page['id'] ) {
				$found[] = $page;
			}
		}
		if ( '' === $wanted && ! $found ) {
			return new \WP_Error( 'bizreview_source', __( 'This token is not for a Page.', 'bizreview' ) );
		}
		if ( count( $found ) > 1 ) {
			/* translators: %s: list of Pages with their IDs. */
			return new \WP_Error( 'bizreview_source', sprintf( __( 'This token is for several Pages. Enter the ID of one of them: %s', 'bizreview' ), self::listing( $found, 'name', 'id' ) ) );
		}
		return array(
			'account'  => $found ? $found[0]['id'] : $wanted,
			'settings' => array( 'way' => $values['way'] ),
			'secret'   => $found ? $found[0]['access_token'] : $secret,
		);
	}

	/**
	 * Pages of the person who signed in.
	 *
	 * @param array $tokens access_token.
	 * @return array[]|\WP_Error
	 */
	public function choices( array $tokens ) {
		$pages = $this->pages( $tokens['access_token'], 'id,name,category,picture.width(100){url}' );
		if ( is_wp_error( $pages ) ) {
			return $pages;
		}
		$list = array();
		foreach ( $pages as $page ) {
			$list[] = array(
				'id'       => $page['id'],
				'name'     => sanitize_text_field( $page['name'] ),
				'detail'   => sanitize_text_field( isset( $page['category'] ) ? $page['category'] : '' ),
				'avatar'   => isset( $page['picture']['data']['url'] ) ? $page['picture']['data']['url'] : '',
				'secret'   => $page['access_token'],
				'settings' => array( 'way' => 'signin' ),
			);
		}
		return $list ? $list : new \WP_Error( 'bizreview_source', __( 'No Page was found. In the Facebook window, tick the Page you want to show.', 'bizreview' ) );
	}

	/**
	 * Load.
	 *
	 * @param string $account  Page ID.
	 * @param array  $settings Not used.
	 * @param string $secret   Page token.
	 * @return array|\WP_Error
	 */
	protected function load( $account, array $settings, $secret ) {
		$path    = rawurlencode( $account );
		$profile = $this->page( $path, $secret );
		if ( is_wp_error( $profile ) ) {
			return $profile;
		}
		$base = 'id,message,created_time,permalink_url,full_picture';
		$more = ',attachments{media_type,url,title,media,subattachments},reactions.limit(0).summary(total_count),comments.limit(0).summary(total_count)';
		$list = $this->graph(
			$path . '/posts',
			array(
				'fields' => $base . $more,
				'limit'  => 50,
			),
			$secret
		);
		$list = is_wp_error( $list ) ? $this->graph(
			$path . '/posts',
			array(
				'fields' => $base,
				'limit'  => 25,
			),
			$secret
		) : $list;
		if ( is_wp_error( $list ) ) {
			return $list;
		}
		$posts = array();
		foreach ( isset( $list['data'] ) ? (array) $list['data'] : array() as $item ) {
			$file  = isset( $item['attachments']['data'][0] ) ? $item['attachments']['data'][0] : array();
			$kind  = isset( $file['media_type'] ) ? $file['media_type'] : '';
			$image = isset( $item['full_picture'] ) ? $item['full_picture'] : '';
			$text  = self::text( isset( $item['message'] ) ? $item['message'] : '' );
			$title = sanitize_text_field( 'link' === $kind && isset( $file['title'] ) ? $file['title'] : '' );
			// "Changed the cover photo" and the like have nothing to show.
			if ( '' === $text && '' === $image ) {
				continue;
			}
			$url     = esc_url_raw( isset( $item['permalink_url'] ) ? $item['permalink_url'] : '' );
			$video   = 0 === strpos( $kind, 'video' );
			$photos  = array();
			foreach ( isset( $file['subattachments']['data'] ) ? (array) $file['subattachments']['data'] : array() as $sub ) {
				if ( isset( $sub['media']['image']['src'] ) ) {
					$photos[] = esc_url_raw( $sub['media']['image']['src'] );
				}
			}
			$posts[] = $this->post(
				array(
					'id'       => sanitize_text_field( $item['id'] ),
					'type'     => $video ? 'video' : ( count( $photos ) > 1 ? 'album' : ( '' !== $image ? 'image' : 'text' ) ),
					'title'    => $title,
					'text'     => $text,
					'image'    => esc_url_raw( $image ),
					'url'      => $url,
					'time'     => (int) strtotime( $item['created_time'] ),
					'likes'    => isset( $item['reactions']['summary']['total_count'] ) ? (int) $item['reactions']['summary']['total_count'] : 0,
					'comments' => isset( $item['comments']['summary']['total_count'] ) ? (int) $item['comments']['summary']['total_count'] : 0,
					'embed'    => $video && ! empty( $file['url'] ) ? 'https://www.facebook.com/plugins/video.php?show_text=false&href=' . rawurlencode( $file['url'] ) : '',
					'more'     => $photos,
				)
			);
		}
		return array(
			'profile' => $profile,
			'posts'   => $posts,
		);
	}

	/**
	 * Profile of a Page.
	 *
	 * @param string $path  Page ID.
	 * @param string $token Token.
	 * @return array|\WP_Error
	 */
	protected function page( $path, $token ) {
		$base = 'name,username,link,about,followers_count,picture.width(200){url}';
		// One field a token may not read makes the whole answer fail.
		foreach ( array( $base . ',fan_count,cover{source}', $base, 'name,link' ) as $fields ) {
			$page = $this->graph( $path, array( 'fields' => $fields ), $token );
			if ( ! is_wp_error( $page ) ) {
				break;
			}
		}
		return is_wp_error( $page ) ? $page : self::profile(
			array(
				'name'      => sanitize_text_field( $page['name'] ),
				'handle'    => sanitize_text_field( isset( $page['username'] ) ? '@' . $page['username'] : '' ),
				'url'       => esc_url_raw( isset( $page['link'] ) ? $page['link'] : 'https://www.facebook.com/' . $path ),
				'avatar'    => esc_url_raw( isset( $page['picture']['data']['url'] ) ? $page['picture']['data']['url'] : '' ),
				'cover'     => esc_url_raw( isset( $page['cover']['source'] ) ? $page['cover']['source'] : '' ),
				'bio'       => self::text( isset( $page['about'] ) ? $page['about'] : '' ),
				'likes'     => isset( $page['fan_count'] ) ? (int) $page['fan_count'] : 0,
				'followers' => isset( $page['followers_count'] ) ? (int) $page['followers_count'] : 0,
			)
		);
	}
}
