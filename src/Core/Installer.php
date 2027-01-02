<?php
/**
 * Database tables of saved sources and the review index.
 *
 * Both only add to what earlier versions stored: going back to an earlier
 * version leaves two unused tables and nothing else.
 *
 * @package BizReview
 */

namespace ThemeAtelier\BizReview\Core;

use ThemeAtelier\BizReview\Collect\Requests;
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Creates and updates the tables.
 */
class Installer {

	const VERSION = '3';
	const OPTION  = 'bizreview_tables_version';

	/**
	 * Hook in.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'maybe_install' ), 4 );
	}

	/**
	 * Whether the tables exist.
	 *
	 * @return bool
	 */
	public static function ready() {
		return self::VERSION === get_option( self::OPTION );
	}

	/**
	 * Create the tables once per version. Runs on init, not on activation:
	 * updates do not activate a plugin, and each site of a network needs its
	 * own tables.
	 *
	 * @return void
	 */
	public static function maybe_install() {
		if ( self::ready() || get_transient( 'bizreview_tables_failed' ) ) {
			return;
		}
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$charset  = $wpdb->get_charset_collate();
		$reviews  = ReviewIndex::table();
		$sources  = SourceStore::table();
		$requests = Requests::table();

		dbDelta(
			"CREATE TABLE $reviews (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			provider varchar(20) NOT NULL DEFAULT '',
			source_id bigint(20) unsigned NOT NULL DEFAULT 0,
			external_id varchar(150) NOT NULL DEFAULT '',
			object_id bigint(20) unsigned NOT NULL DEFAULT 0,
			item_id bigint(20) unsigned NOT NULL DEFAULT 0,
			rating decimal(4,2) NOT NULL DEFAULT 0,
			title text NOT NULL,
			content longtext NOT NULL,
			author varchar(191) NOT NULL DEFAULT '',
			author_url text NOT NULL,
			avatar text NOT NULL,
			url text NOT NULL,
			photos longtext NOT NULL,
			reply longtext NOT NULL,
			platform varchar(191) NOT NULL DEFAULT '',
			language varchar(12) NOT NULL DEFAULT '',
			status varchar(20) NOT NULL DEFAULT 'publish',
			hidden tinyint(1) NOT NULL DEFAULT 0,
			pinned tinyint(1) NOT NULL DEFAULT 0,
			reviewed_at datetime DEFAULT NULL,
			expires_at datetime DEFAULT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY origin (provider,source_id,external_id),
			KEY shown (provider,status,hidden,reviewed_at),
			KEY item (item_id)
			) $charset;"
		);
		dbDelta(
			"CREATE TABLE $sources (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			provider varchar(20) NOT NULL DEFAULT '',
			account varchar(191) NOT NULL DEFAULT '',
			name varchar(191) NOT NULL DEFAULT '',
			rating decimal(2,1) NOT NULL DEFAULT 0,
			reviews_count int(10) unsigned NOT NULL DEFAULT 0,
			settings longtext NOT NULL,
			token longtext NOT NULL,
			status varchar(20) NOT NULL DEFAULT '',
			error text NOT NULL,
			synced_at datetime DEFAULT NULL,
			created_at datetime DEFAULT NULL,
			PRIMARY KEY  (id),
			KEY account (provider,account)
			) $charset;"
		);

		dbDelta(
			"CREATE TABLE $requests (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			email varchar(191) NOT NULL DEFAULT '',
			name varchar(191) NOT NULL DEFAULT '',
			link text NOT NULL,
			order_id bigint(20) unsigned NOT NULL DEFAULT 0,
			status varchar(12) NOT NULL DEFAULT 'waiting',
			reminded tinyint(1) NOT NULL DEFAULT 0,
			token varchar(32) NOT NULL DEFAULT '',
			error text NOT NULL,
			due_at datetime DEFAULT NULL,
			sent_at datetime DEFAULT NULL,
			created_at datetime DEFAULT NULL,
			PRIMARY KEY  (id),
			KEY email (email),
			KEY token (token),
			KEY due (status,due_at),
			KEY order_id (order_id)
			) $charset;"
		);

		foreach ( array( $reviews, $sources, $requests ) as $table ) {
			if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) ) !== $table ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Checks its own table once.
				// Everything from earlier versions works without the tables.
				set_transient( 'bizreview_tables_failed', 1, HOUR_IN_SECONDS );
				return;
			}
		}
		$first = false === get_option( self::OPTION );
		update_option( self::OPTION, self::VERSION );

		// The place earlier versions used becomes the first saved source.
		if ( $first ) {
			SourceStore::remember_default_place( (string) bizreview_get_option( 'gplaceid' ) );
		}
		ReviewIndex::rebuild();
	}
}
