<?php
/**
 * Saved widgets: private posts with one array of settings.
 *
 * @package BizReview
 */

namespace ThemeAtelier\BizReview\Core;

use ThemeAtelier\BizReview\Frontend\Sitewide;
use ThemeAtelier\BizReview\Frontend\WidgetSettings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Widget store.
 */
class WidgetStore {

	const TYPE    = 'bizreview_widget';
	const META    = '_bizreview_widget';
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
						'label'      => __( 'Review widgets', 'bizreview' ),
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
	 * Settings of a widget.
	 *
	 * @param int $id Widget ID.
	 * @return array|null
	 */
	public static function settings( $id ) {
		$post = get_post( $id );
		if ( ! $post || self::TYPE !== $post->post_type || 'publish' !== $post->post_status ) {
			return null;
		}
		$stored = get_post_meta( $id, self::META, true );
		return WidgetSettings::sanitize( isset( $stored['settings'] ) ? $stored['settings'] : array() );
	}

	/**
	 * Every widget: id => title, the last changed first.
	 *
	 * @param string $type Post type.
	 * @return array
	 */
	public static function titles( $type = self::TYPE ) {
		$titles = array();
		foreach (
			get_posts(
				array(
					'post_type'   => $type,
					'post_status' => 'publish',
					'numberposts' => 500,
					'orderby'     => 'modified',
				)
			) as $post
		) {
			$titles[ $post->ID ] = '' !== $post->post_title ? $post->post_title : __( '(no title)', 'bizreview' );
		}
		return $titles;
	}

	/**
	 * Create or change a widget.
	 *
	 * @param int    $id       Widget ID, 0 for a new one.
	 * @param string $title    Name.
	 * @param array  $settings Settings.
	 * @return int|\WP_Error
	 */
	public static function save( $id, $title, array $settings ) {
		$post = array(
			'post_type'   => self::TYPE,
			'post_status' => 'publish',
			'post_title'  => wp_slash( '' !== trim( $title ) ? trim( $title ) : __( 'Review widget', 'bizreview' ) ),
		);
		if ( $id ) {
			$post['ID'] = $id;
		}
		$old = $id ? get_post_meta( $id, self::META, true ) : array();
		$id  = $id ? wp_update_post( $post, true ) : wp_insert_post( $post, true );
		if ( ! is_wp_error( $id ) ) {
			$clean = WidgetSettings::sanitize( $settings );
			update_post_meta(
				$id,
				self::META,
				wp_slash(
					array(
						'version'  => self::VERSION,
						// Options only Pro knows stay when Free saves the widget.
						'settings' => $clean + ( isset( $old['settings'] ) && is_array( $old['settings'] ) ? $old['settings'] : array() ),
					)
				)
			);
			Sitewide::update( $id, 'inline' !== $clean['placement'] );
		}
		return $id;
	}

	/**
	 * Posts and pages that contain widgets: widget ID => list of titles and
	 * links. Page builders keep their content elsewhere, so this can miss some.
	 *
	 * @param string $tag   Shortcode.
	 * @param string $block Block.
	 * @param string $find  Pattern that finds the ids.
	 * @return array
	 */
	public static function usage( $tag = 'bizreview', $block = 'bizreview/widget', $find = '/\[bizreview\s[^\]]*?id=["\']?(\d+)|wp:bizreview\/widget\s+\{[^}]*?"id":(\d+)/' ) {
		global $wpdb;
		$usage = array();
		$posts = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Text search over all types, admin only.
			$wpdb->prepare(
				"SELECT ID, post_title, post_content FROM {$wpdb->posts} WHERE post_status IN ('publish','draft','private','future','pending') AND post_type <> 'revision' AND ( post_content LIKE %s OR post_content LIKE %s ) LIMIT 500",
				'%' . $wpdb->esc_like( '[' . $tag . ' ' ) . '%',
				'%' . $wpdb->esc_like( 'wp:' . $block ) . '%'
			)
		);
		foreach ( $posts as $post ) {
			preg_match_all( $find, $post->post_content, $found );
			foreach ( array_unique( array_filter( array_merge( $found[1], $found[2] ) ) ) as $id ) {
				$usage[ (int) $id ][] = array(
					'title' => '' !== $post->post_title ? $post->post_title : __( '(no title)', 'bizreview' ),
					'link'  => (string) get_edit_post_link( $post->ID, 'raw' ),
				);
			}
		}
		return $usage;
	}
}
