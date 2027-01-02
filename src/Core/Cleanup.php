<?php
/**
 * Deletes everything BizReview stored. Runs only from uninstall.php, when the
 * user switched it on in the settings and the other edition is not installed.
 *
 * @package BizReview
 */

namespace ThemeAtelier\BizReview\Core;

use ThemeAtelier\BizReview\Feeds\Images;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Uninstall cleanup.
 */
class Cleanup {

	/**
	 * Clean the current site, if its settings ask for it.
	 *
	 * @return void
	 */
	public static function site() {
		$options = get_option( 'bizreview_options', array() );
		if ( ! is_array( $options ) || ! isset( $options['delete_data'] ) || 'yes' !== $options['delete_data'] ) {
			return;
		}
		global $wpdb;
		// The post types are not registered while uninstalling, so ask the database.
		$ids = $wpdb->get_col( "SELECT ID FROM {$wpdb->posts} WHERE post_type IN ('bizreview','reviewbadges','google_review','bizreview_widget','bizreview_feed')" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Once, while uninstalling.
		foreach ( $ids as $id ) {
			// Photos that customers sent with the review.
			foreach ( (array) get_post_meta( (int) $id, '_bizreview_photos', true ) as $photo ) {
				if ( $photo ) {
					wp_delete_attachment( (int) $photo, true );
				}
			}
			wp_delete_post( (int) $id, true );
		}
		// Neither is the category type, and WordPress only deletes terms of a known one.
		register_taxonomy( 'review_category', 'bizreview' );
		$terms = get_terms(
			array(
				'taxonomy'   => 'review_category',
				'hide_empty' => false,
				'fields'     => 'ids',
			)
		);
		foreach ( is_array( $terms ) ? $terms : array() as $term ) {
			wp_delete_term( (int) $term, 'review_category' );
		}
		foreach ( array( 'bizreview_reviews', 'bizreview_sources', 'bizreview_requests', 'biz_visitor_statistics' ) as $table ) {
			$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}$table" ); // phpcs:ignore WordPress.DB -- Its own tables.
		}
		foreach ( (array) get_option( 'bizreview_cache_keys', array() ) as $key ) {
			delete_transient( $key );
			delete_transient( $key . '_err' );
		}
		Images::delete_all();
		// Access tokens, unfinished sign-ins and loaded posts.
		foreach ( array( 'bizreview_access_', 'bizreview_flow_', 'bizreview_connect_status', 'bizreview_src_' ) as $name ) {
			$rows = $wpdb->get_col( $wpdb->prepare( "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s", $wpdb->esc_like( '_transient_' . $name ) . '%' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Once, while uninstalling.
			foreach ( $rows as $row ) {
				delete_transient( substr( $row, 11 ) );
			}
		}
		foreach ( array( 'bizreview_options', 'bizreview_api_detected', 'bizreview_cache_keys', 'bizreview_db_version', 'bizreview_pro_db_version', 'bizreview_tables_version', 'bizreview_index', 'bizreview_sitewide', 'bizreview_collect', 'bizreview_instagram_pages', 'biz_db_table_version' ) as $option ) {
			delete_option( $option );
		}
	}

	/**
	 * Stop the background jobs.
	 *
	 * @return void
	 */
	public static function unschedule() {
		wp_clear_scheduled_hook( 'bizreview_index_batch' );
		wp_clear_scheduled_hook( 'bizreview_index_weekly' );
		wp_clear_scheduled_hook( 'bizreview_requests_send' );
		wp_clear_scheduled_hook( 'bizreview_google_refresh' );
		wp_clear_scheduled_hook( 'bizreview_feeds_refresh' );
		wp_clear_scheduled_hook( 'bizreview_feed_images' );
	}
}
