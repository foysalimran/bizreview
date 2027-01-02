<?php
/**
 * YouTube: a channel or a playlist. Works without a key through the feed
 * YouTube offers for every channel, which has the 15 newest videos. With the
 * site's own key it reads 50 videos, the picture and the number of subscribers.
 *
 * @package BizReview
 */

namespace ThemeAtelier\BizReview\Feeds;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * YouTube.
 */
class YouTube extends Network {

	const SHARES_SECRET = true;

	const API  = 'https://www.googleapis.com/youtube/v3/';
	const SITE = 'https://www.youtube.com/';

	/**
	 * Id.
	 *
	 * @return string
	 */
	public function platform() {
		return 'youtube';
	}

	/**
	 * Name.
	 *
	 * @return string
	 */
	public function label() {
		return 'YouTube';
	}

	/**
	 * Mark.
	 *
	 * @return array
	 */
	public function look() {
		return array(
			'color'  => '#d90000',
			'letter' => 'Y',
		);
	}

	/**
	 * Shape.
	 *
	 * @return string
	 */
	public function ratio() {
		return 'wide';
	}

	/**
	 * Its picture links do not expire.
	 *
	 * @return bool
	 */
	public function keeps_images() {
		return false;
	}

	/**
	 * By its link, or with a key.
	 *
	 * @return array[]
	 */
	public function ways() {
		$link = array(
			'id'          => 'link',
			'label'       => __( 'Link to the channel or playlist', 'bizreview' ),
			'placeholder' => 'https://www.youtube.com/@yourchannel',
		);
		return array(
			array(
				'id'     => 'link',
				'title'  => __( 'Channel link', 'bizreview' ),
				'note'   => __( 'Recommended', 'bizreview' ),
				'icon'   => 'link',
				'fields' => array( $link ),
				'points' => array(
					array( 'yes', __( 'No key and no sign-in', 'bizreview' ) ),
					array( 'yes', __( 'The 15 newest videos of any channel or playlist', 'bizreview' ) ),
					array( 'no', __( 'No profile picture and no number of subscribers', 'bizreview' ) ),
				),
			),
			array(
				'id'     => 'key',
				'title'  => __( 'API key', 'bizreview' ),
				'note'   => __( 'More videos', 'bizreview' ),
				'icon'   => 'key',
				'fields' => array(
					$link,
					array(
						'id'        => 'key',
						'label'     => __( 'YouTube API key', 'bizreview' ),
						'help'      => __( 'Free. Enable the YouTube Data API in your Google Cloud project and create a key.', 'bizreview' ),
						'link'      => 'https://console.cloud.google.com/apis/library/youtube.googleapis.com',
						'link_text' => __( 'Open Google Cloud', 'bizreview' ),
						'secret'    => true,
					),
				),
				'points' => array(
					array( 'yes', __( 'The 50 newest videos', 'bizreview' ) ),
					array( 'yes', __( 'Profile picture, description and number of subscribers', 'bizreview' ) ),
				),
			),
		);
	}

	/**
	 * Channel or playlist of a link.
	 *
	 * @param array  $values Values.
	 * @param string $secret Key.
	 * @return array|\WP_Error
	 */
	protected function find( array $values, $secret ) {
		$secret = 'key' === $values['way'] ? $secret : '';
		$link = trim( isset( $values['link'] ) ? (string) $values['link'] : '' );
		$id   = '';
		if ( preg_match( '/[?&]list=([\w-]{12,60})/', $link, $found ) || preg_match( '/^(PL[\w-]{12,60})$/', $link, $found ) ) {
			$id = $found[1];
		} elseif ( preg_match( '#(?:^|/channel/)(UC[\w-]{22})(?:$|[/?])#', $link, $found ) ) {
			$id = $found[1];
		} elseif ( preg_match( '#^(?:https?://)?(?:(?:www|m)\.)?youtube\.com/(@[^/?\#\s]+|(?:c|user)/[^/?\#\s]+)#i', $link, $found ) || preg_match( '/^(@[^\/?#\s]+)$/', $link, $found ) ) {
			$id = $this->channel_of( $found[1], $secret );
			if ( is_wp_error( $id ) ) {
				return $id;
			}
		}
		if ( '' === $id ) {
			return new \WP_Error( 'bizreview_source', __( 'Enter the link to a channel or a playlist, for example https://www.youtube.com/@yourchannel', 'bizreview' ) );
		}
		return array(
			'account'  => $id,
			'settings' => array( 'way' => $values['way'] ),
			'secret'   => $secret,
		);
	}

	/**
	 * Id of a channel by its name.
	 *
	 * @param string $path "@name", "c/name" or "user/name".
	 * @param string $key  Key.
	 * @return string|\WP_Error
	 */
	private function channel_of( $path, $key ) {
		$name = rawurldecode( $path );
		if ( '' !== $key && '@' === $name[0] ) {
			$found = $this->json( self::API . 'channels?part=id&forHandle=' . rawurlencode( $name ) . '&key=' . rawurlencode( $key ) );
			if ( is_wp_error( $found ) ) {
				return $found;
			}
			if ( isset( $found['items'][0]['id'] ) ) {
				return (string) $found['items'][0]['id'];
			}
			return new \WP_Error( 'bizreview_source', __( 'YouTube does not know this channel.', 'bizreview' ) );
		}
		// The page of a channel names the address of its feed, for feed readers.
		$page = wp_remote_get(
			self::SITE . implode( '/', array_map( 'rawurlencode', explode( '/', $name ) ) ),
			array(
				'timeout'             => 12,
				'limit_response_size' => 3 * MB_IN_BYTES,
			)
		);
		if ( ! is_wp_error( $page ) && preg_match( '#feeds/videos\.xml\?channel_id=(UC[\w-]{22})#', wp_remote_retrieve_body( $page ), $found ) ) {
			return $found[1];
		}
		return new \WP_Error( 'bizreview_source', __( 'YouTube did not say which channel this is. Check the link, or choose “API key”.', 'bizreview' ) );
	}

	/**
	 * Load.
	 *
	 * @param string $account  Channel or playlist.
	 * @param array  $settings Not used.
	 * @param string $secret   Key.
	 * @return array|\WP_Error
	 */
	protected function load( $account, array $settings, $secret ) {
		return '' === $secret ? $this->by_feed( $account ) : $this->by_key( $account, $secret );
	}

	/**
	 * Through the public feed.
	 *
	 * @param string $account Channel or playlist.
	 * @return array|\WP_Error
	 */
	private function by_feed( $account ) {
		$channel  = 0 === strpos( $account, 'UC' );
		$response = wp_remote_get( self::SITE . 'feeds/videos.xml?' . ( $channel ? 'channel_id=' : 'playlist_id=' ) . rawurlencode( $account ), array( 'timeout' => 12 ) );
		if ( is_wp_error( $response ) ) {
			return $response;
		}
		$before = libxml_use_internal_errors( true );
		$xml    = 200 === (int) wp_remote_retrieve_response_code( $response ) ? simplexml_load_string( wp_remote_retrieve_body( $response ), 'SimpleXMLElement', LIBXML_NONET ) : false;
		libxml_clear_errors();
		libxml_use_internal_errors( $before );
		if ( ! $xml ) {
			return new \WP_Error( 'bizreview_source', __( 'YouTube has no public videos here. Check the link, or add an API key.', 'bizreview' ) );
		}
		$posts = array();
		foreach ( $xml->entry as $entry ) {
			$id    = (string) $entry->children( 'http://www.youtube.com/xml/schemas/2015' )->videoId;
			$media = $entry->children( 'http://search.yahoo.com/mrss/' )->group;
			$stats = $media->community->statistics;
			$likes = $media->community->starRating;
			if ( preg_match( '/^[\w-]{6,20}$/', $id ) ) {
				$posts[] = $this->video(
					$id,
					(string) $entry->title,
					(string) $media->description,
					(string) $entry->published,
					'https://i.ytimg.com/vi/' . $id . '/hqdefault.jpg',
					$stats ? (int) $stats->attributes()->views : 0,
					$likes ? (int) $likes->attributes()->count : 0
				);
			}
		}
		$name = sanitize_text_field( (string) $xml->title );
		return array(
			'profile' => self::profile(
				array(
					'name' => $name,
					'url'  => self::SITE . ( $channel ? 'channel/' : 'playlist?list=' ) . $account,
				)
			),
			'posts'   => $posts,
		);
	}

	/**
	 * Through the Data API.
	 *
	 * @param string $account Channel or playlist.
	 * @param string $key     Key.
	 * @return array|\WP_Error
	 */
	private function by_key( $account, $key ) {
		$end     = '&key=' . rawurlencode( $key );
		$channel = 0 === strpos( $account, 'UC' );
		$owner   = $this->json( self::API . ( $channel ? 'channels?part=snippet,statistics,contentDetails&id=' : 'playlists?part=snippet&id=' ) . rawurlencode( $account ) . $end );
		if ( is_wp_error( $owner ) ) {
			return $owner;
		}
		if ( empty( $owner['items'][0] ) ) {
			return new \WP_Error( 'bizreview_source', __( 'YouTube does not know this channel.', 'bizreview' ) );
		}
		$owner = $owner['items'][0];
		$list  = $channel ? $owner['contentDetails']['relatedPlaylists']['uploads'] : $account;
		$items = $this->json( self::API . 'playlistItems?part=snippet,contentDetails&maxResults=50&playlistId=' . rawurlencode( $list ) . $end );
		if ( is_wp_error( $items ) ) {
			return $items;
		}
		$items = isset( $items['items'] ) ? $items['items'] : array();
		$ids   = array_map(
			static function ( $item ) {
				return $item['contentDetails']['videoId'];
			},
			$items
		);
		$stats = $ids ? $this->json( self::API . 'videos?part=statistics&id=' . rawurlencode( implode( ',', $ids ) ) . $end ) : array();
		if ( is_wp_error( $stats ) ) {
			return $stats;
		}
		$stats = array_column( isset( $stats['items'] ) ? $stats['items'] : array(), 'statistics', 'id' );
		$posts = array();
		foreach ( $items as $item ) {
			$id = $item['contentDetails']['videoId'];
			// Private and deleted videos stay in lists, but have no numbers.
			if ( ! isset( $stats[ $id ] ) || ! preg_match( '/^[\w-]{6,20}$/', $id ) ) {
				continue;
			}
			$s     = $item['snippet'];
			$image = '';
			foreach ( array( 'standard', 'high', 'medium', 'default' ) as $size ) {
				if ( isset( $s['thumbnails'][ $size ]['url'] ) ) {
					$image = $s['thumbnails'][ $size ]['url'];
					break;
				}
			}
			$date    = isset( $item['contentDetails']['videoPublishedAt'] ) ? $item['contentDetails']['videoPublishedAt'] : $s['publishedAt'];
			$posts[] = $this->video( $id, $s['title'], $s['description'], $date, $image, isset( $stats[ $id ]['viewCount'] ) ? (int) $stats[ $id ]['viewCount'] : 0, isset( $stats[ $id ]['likeCount'] ) ? (int) $stats[ $id ]['likeCount'] : 0 );
		}
		$s = $owner['snippet'];
		return array(
			'profile' => self::profile(
				array(
					'name'      => sanitize_text_field( $s['title'] ),
					'handle'    => sanitize_text_field( $channel && isset( $s['customUrl'] ) ? $s['customUrl'] : '' ),
					'url'       => self::SITE . ( $channel ? 'channel/' : 'playlist?list=' ) . $account,
					'avatar'    => esc_url_raw( $channel && isset( $s['thumbnails']['medium']['url'] ) ? $s['thumbnails']['medium']['url'] : '' ),
					'bio'       => self::text( $s['description'] ),
					'followers' => isset( $owner['statistics']['subscriberCount'] ) && empty( $owner['statistics']['hiddenSubscriberCount'] ) ? (int) $owner['statistics']['subscriberCount'] : 0,
					'posts'     => isset( $owner['statistics']['videoCount'] ) ? (int) $owner['statistics']['videoCount'] : 0,
				)
			),
			'posts'   => $posts,
		);
	}

	/**
	 * A video.
	 *
	 * @param string $id    Id.
	 * @param string $title Title.
	 * @param string $text  Description.
	 * @param string $date  Date.
	 * @param string $image Picture.
	 * @param int    $views Views.
	 * @param int    $likes Likes.
	 * @return array
	 */
	private function video( $id, $title, $text, $date, $image, $views, $likes ) {
		return $this->post(
			array(
				'id'    => $id,
				'type'  => 'video',
				'title' => sanitize_text_field( $title ),
				'text'  => self::text( $text ),
				'image' => esc_url_raw( $image ),
				'url'   => self::SITE . 'watch?v=' . $id,
				'time'  => (int) strtotime( $date ),
				'views' => $views,
				'likes' => $likes,
				'embed' => 'https://www.youtube-nocookie.com/embed/' . $id,
			)
		);
	}
}
