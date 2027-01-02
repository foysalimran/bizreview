<?php
/**
 * Saved feeds: private posts with one array of settings.
 *
 * @package BizReview
 */

namespace ThemeAtelier\BizReview\Feeds;

use ThemeAtelier\BizReview\Core\WidgetStore;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Feed store.
 */
class FeedStore {

	const TYPE    = 'bizreview_feed';
	const META    = '_bizreview_feed';
	const VERSION = 1;

	/**
	 * Hook in.
	 *
	 * @return void
	 */
	public static function init() {
		add_action(
			'init',
			static function () {
				register_post_type(
					self::TYPE,
					array(
						'label'      => __( 'Social feeds', 'bizreview' ),
						'public'     => false,
						'rewrite'    => false,
						'query_var'  => false,
						'can_export' => true,
						'supports'   => array( 'title' ),
					)
				);
			},
			3
		);
	}

	/**
	 * Settings of a feed.
	 *
	 * @param int $id Feed ID.
	 * @return array|null
	 */
	public static function settings( $id ) {
		$post = get_post( $id );
		if ( ! $post || self::TYPE !== $post->post_type || 'publish' !== $post->post_status ) {
			return null;
		}
		$stored = get_post_meta( $id, self::META, true );
		return FeedSettings::sanitize( isset( $stored['settings'] ) ? $stored['settings'] : array() );
	}

	/**
	 * Every feed: id => title, the last changed first.
	 *
	 * @return array
	 */
	public static function titles() {
		return WidgetStore::titles( self::TYPE );
	}

	/**
	 * Create or change a feed.
	 *
	 * @param int    $id       Feed ID, 0 for a new one.
	 * @param string $title    Name.
	 * @param array  $settings Settings.
	 * @return int|\WP_Error
	 */
	public static function save( $id, $title, array $settings ) {
		$post = array(
			'post_type'   => self::TYPE,
			'post_status' => 'publish',
			'post_title'  => wp_slash( '' !== trim( $title ) ? trim( $title ) : __( 'Social feed', 'bizreview' ) ),
		);
		if ( $id ) {
			$post['ID'] = $id;
		}
		$old = $id ? get_post_meta( $id, self::META, true ) : array();
		$id  = $id ? wp_update_post( $post, true ) : wp_insert_post( $post, true );
		if ( ! is_wp_error( $id ) ) {
			update_post_meta(
				$id,
				self::META,
				wp_slash(
					array(
						'version'  => self::VERSION,
						// Options only Pro knows stay when Free saves the feed.
						'settings' => FeedSettings::sanitize( $settings ) + ( isset( $old['settings'] ) && is_array( $old['settings'] ) ? $old['settings'] : array() ),
					)
				)
			);
		}
		return $id;
	}
}
