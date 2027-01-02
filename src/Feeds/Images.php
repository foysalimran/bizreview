<?php
/**
 * Small copies of the pictures of posts. Links to the originals end after
 * hours (TikTok) or days, and with a copy the browsers of visitors do not
 * contact the network before they click.
 *
 * @package BizReview
 */

namespace ThemeAtelier\BizReview\Feeds;

use ThemeAtelier\BizReview\Core\SourceStore;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Pictures in uploads/bizreview-feeds.
 */
class Images {

	const CRON   = 'bizreview_feed_images';
	const FOLDER = 'bizreview-feeds';

	/**
	 * Files that exist, by name.
	 *
	 * @var array|null
	 */
	private static $files = null;

	/**
	 * Folder.
	 *
	 * @param string $what basedir|baseurl.
	 * @return string With a slash at the end.
	 */
	private static function folder( $what ) {
		$uploads = wp_upload_dir( null, false );
		$folder  = trailingslashit( $uploads[ $what ] ) . self::FOLDER . '/';
		return 'baseurl' === $what ? set_url_scheme( $folder ) : $folder;
	}

	/**
	 * File name of a picture.
	 *
	 * @param string $network Network.
	 * @param string $id      Post id, or the address of a profile.
	 * @return string
	 */
	private static function name( $network, $id ) {
		return md5( $network . '|' . $id ) . '.jpg';
	}

	/**
	 * Files that exist.
	 *
	 * @return array
	 */
	private static function files() {
		if ( null === self::$files ) {
			$folder      = self::folder( 'basedir' );
			self::$files = is_dir( $folder ) ? array_flip( (array) scandir( $folder ) ) : array();
		}
		return self::$files;
	}

	/**
	 * Address to show: the copy, or the original while there is none.
	 *
	 * @param string $network  Network.
	 * @param string $id       Post id, or the address of a profile.
	 * @param string $original Address at the network.
	 * @return string
	 */
	public static function url( $network, $id, $original ) {
		$name = self::name( $network, $id );
		return isset( self::files()[ $name ] ) ? self::folder( 'baseurl' ) . $name : $original;
	}

	/**
	 * Make copies soon, without anybody waiting.
	 *
	 * @return void
	 */
	public static function soon() {
		if ( ! wp_next_scheduled( self::CRON ) ) {
			wp_schedule_single_event( time(), self::CRON );
		}
	}

	/**
	 * Pictures of an account: file name => address and width.
	 *
	 * @param array $data Profile and posts.
	 * @return array
	 */
	private static function wanted( array $data ) {
		$wanted = array();
		foreach ( $data['posts'] as $post ) {
			if ( '' !== $post['image'] && Networks::of( $post['network'] )->keeps_images() ) {
				$wanted[ self::name( $post['network'], $post['id'] ) ] = array( $post['image'], 720 );
			}
		}
		$first = reset( $data['posts'] );
		if ( $first && Networks::of( $first['network'] )->keeps_images() ) {
			$url = $data['profile']['url'];
			if ( '' !== $data['profile']['avatar'] ) {
				$wanted[ self::name( $first['network'], $url ) ] = array( $data['profile']['avatar'], 720 );
			}
			if ( ! empty( $data['profile']['cover'] ) ) {
				$wanted[ self::name( $first['network'], $url . '#cover' ) ] = array( $data['profile']['cover'], 1400 );
			}
		}
		return $wanted;
	}

	/**
	 * Copy what is missing, and remove what no account has any more.
	 *
	 * @return void
	 */
	public static function save_all() {
		$start  = time();
		$folder = self::folder( 'basedir' );
		if ( ! wp_mkdir_p( $folder ) ) {
			return;
		}
		$wanted = array();
		$whole  = true;
		foreach ( SourceStore::feeds() as $source ) {
			$data = Networks::get( $source['provider'] )->kept( $source );
			// Without its posts it is not known which pictures it needs.
			$whole = $whole && $data;
			$wanted += $data ? self::wanted( $data ) : array();
		}
		self::$files = null;
		foreach ( $wanted as $name => $picture ) {
			if ( ! isset( self::files()[ $name ] ) ) {
				if ( time() - $start > 40 ) {
					wp_schedule_single_event( time() + MINUTE_IN_SECONDS, self::CRON );
					break;
				}
				self::save( $picture[0], $folder . $name, $picture[1] );
			}
		}
		if ( $whole ) {
			foreach ( array_keys( self::files() ) as $name ) {
				// A day of patience: pages kept by a cache may still show it.
				if ( preg_match( '/^[a-f0-9]{32}\.jpg$/', $name ) && ! isset( $wanted[ $name ] ) && filemtime( $folder . $name ) < time() - DAY_IN_SECONDS ) {
					wp_delete_file( $folder . $name );
				}
			}
		}
		self::$files = null;
	}

	/**
	 * Copy one picture, made smaller.
	 *
	 * @param string $url  Address.
	 * @param string $file File.
	 * @param int    $most Width at most.
	 * @return void
	 */
	private static function save( $url, $file, $most ) {
		$response = wp_safe_remote_get(
			$url,
			array(
				'timeout'             => 12,
				'limit_response_size' => 12 * MB_IN_BYTES,
			)
		);
		$body     = wp_remote_retrieve_body( $response );
		if ( 200 !== (int) wp_remote_retrieve_response_code( $response ) || ! @getimagesizefromstring( $body ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- Warns about files that are no image.
			return;
		}
		require_once ABSPATH . 'wp-admin/includes/file.php';
		$temp = wp_tempnam( 'bizreview-feed' );
		if ( ! $temp ) {
			return;
		}
		file_put_contents( $temp, $body ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- Temporary file.
		$editor = wp_get_image_editor( $temp );
		if ( ! is_wp_error( $editor ) ) {
			$size = $editor->get_size();
			if ( $size['width'] > $most ) {
				$editor->resize( $most, null );
			}
			$editor->set_quality( 82 );
			$editor->save( $file, 'image/jpeg' );
		}
		wp_delete_file( $temp );
	}

	/**
	 * Delete the pictures of an account.
	 *
	 * @param array $data Profile and posts.
	 * @return void
	 */
	public static function delete( array $data ) {
		foreach ( array_keys( self::wanted( $data ) ) as $name ) {
			if ( isset( self::files()[ $name ] ) ) {
				wp_delete_file( self::folder( 'basedir' ) . $name );
			}
		}
		self::$files = null;
	}

	/**
	 * Delete the folder, while uninstalling.
	 *
	 * @return void
	 */
	public static function delete_all() {
		$folder = self::folder( 'basedir' );
		foreach ( array_keys( self::files() ) as $name ) {
			if ( preg_match( '/^[a-f0-9]{32}\.jpg$/', $name ) ) {
				wp_delete_file( $folder . $name );
			}
		}
		if ( is_dir( $folder ) ) {
			@rmdir( $folder ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged,WordPress.WP.AlternativeFunctions.file_system_operations_rmdir -- Only when nothing else is in it.
		}
	}
}
