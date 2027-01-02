<?php
/**
 * Where reviews come from.
 *
 * Connected accounts (a Google place) are rows of a table. The site's own
 * reviews and WooCommerce need no connection, so they are always there under
 * the ids "own" and "woocommerce".
 *
 * @package BizReview
 */

namespace ThemeAtelier\BizReview\Core;

use ThemeAtelier\BizReview\Feeds\Networks;
use ThemeAtelier\BizReview\Sources\Registry;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- The plugin's own small table; the name comes from table().

/**
 * Source store.
 */
class SourceStore {

	/**
	 * Rows of this request.
	 *
	 * @var array|null
	 */
	private static $rows = null;

	/**
	 * Hook in.
	 *
	 * @return void
	 */
	public static function init() {
		// A default Place ID entered later in the settings is offered as a source too.
		$remember = static function ( $old, $options ) {
			if ( is_array( $options ) && ! empty( $options['gplaceid'] ) && Installer::ready() ) {
				self::remember_default_place( (string) $options['gplaceid'] );
			}
		};
		add_action( 'update_option_bizreview_options', $remember, 10, 2 );
	}

	/**
	 * Table name.
	 *
	 * @return string
	 */
	public static function table() {
		global $wpdb;
		return $wpdb->prefix . 'bizreview_sources';
	}

	/**
	 * Connected accounts.
	 *
	 * @param callable $known Whether a provider is wanted.
	 * @return array[]
	 */
	private static function rows( callable $known ) {
		$sources = array();
		if ( Installer::ready() ) {
			global $wpdb;
			$table = self::table();
			if ( null === self::$rows ) {
				self::$rows = (array) $wpdb->get_results( "SELECT id, provider, account, name, settings, token, error FROM $table ORDER BY id", ARRAY_A );
			}
			foreach ( self::$rows as $row ) {
				if ( $known( $row['provider'] ) ) {
					$settings        = json_decode( (string) $row['settings'], true );
					$row['settings'] = is_array( $settings ) ? $settings : array();
					$row['secret']   = Secret::unlock( $row['token'] );
					unset( $row['token'] );
					$sources[] = $row;
				}
			}
		}
		return $sources;
	}

	/**
	 * Accounts whose posts are shown.
	 *
	 * @return array[]
	 */
	public static function feeds() {
		return self::rows( array( Networks::class, 'get' ) );
	}

	/**
	 * Every usable source of reviews.
	 *
	 * @return array[] id, provider, account, name, settings, secret.
	 */
	public static function all() {
		$sources = self::rows( array( Registry::class, 'get' ) );
		foreach ( Registry::all() as $id => $provider ) {
			if ( ! $provider->needs_account() && $provider->available() ) {
				$sources[] = array(
					'id'       => $id,
					'provider' => $id,
					'account'  => '',
					'name'     => $provider->label(),
					'settings' => array(),
					'secret'   => '',
				);
			}
		}
		return $sources;
	}

	/**
	 * One source.
	 *
	 * @param string|int $id Row id, "own" or "woocommerce".
	 * @return array|null
	 */
	public static function get( $id ) {
		foreach ( self::all() as $source ) {
			if ( (string) $source['id'] === (string) $id ) {
				return $source;
			}
		}
		return null;
	}

	/**
	 * Whether a row exists, even if this edition cannot use it.
	 *
	 * @param string $id Row id.
	 * @return bool
	 */
	public static function exists( $id ) {
		self::all();
		return in_array( (string) $id, array_map( 'strval', array_column( (array) self::$rows, 'id' ) ), true );
	}

	/**
	 * Add an account, or return the row that already has it.
	 *
	 * @param string $provider Provider id.
	 * @param string $account  Account id, e.g. a Place ID.
	 * @param string $name     Label chosen by the user.
	 * @param array  $settings More about the account.
	 * @param string $secret   Access key.
	 * @return int Row id, 0 on failure.
	 */
	public static function add( $provider, $account, $name = '', array $settings = array(), $secret = '' ) {
		global $wpdb;
		$table = self::table();
		$id    = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM $table WHERE provider = %s AND account = %s", $provider, $account ) );
		if ( $id ) {
			// Connecting it again is how a new key is entered.
			if ( '' !== $secret ) {
				self::change(
					$id,
					array(
						'settings' => wp_json_encode( $settings ),
						'token'    => Secret::lock( $secret ),
						'error'    => '',
					)
				);
			}
			if ( '' !== $name ) {
				$wpdb->query( $wpdb->prepare( "UPDATE $table SET name = %s WHERE id = %d AND name = ''", $name, $id ) );
				self::$rows = null;
			}
			return $id;
		}
		$done = $wpdb->insert(
			$table,
			array(
				'provider'   => $provider,
				'account'    => $account,
				'name'       => $name,
				'settings'   => wp_json_encode( $settings ),
				'token'      => Secret::lock( $secret ),
				'error'      => '',
				'created_at' => current_time( 'mysql', true ),
			)
		);
		self::$rows = null;
		return $done ? (int) $wpdb->insert_id : 0;
	}

	/**
	 * Change columns.
	 *
	 * @param int   $id  Row id.
	 * @param array $row Columns.
	 * @return void
	 */
	public static function change( $id, array $row ) {
		global $wpdb;
		$wpdb->update( self::table(), $row, array( 'id' => (int) $id ) );
		self::$rows = null;
	}

	/**
	 * Save a renewed token.
	 *
	 * @param string $provider Provider id.
	 * @param string $account  Account.
	 * @param string $secret   Token.
	 * @return void
	 */
	public static function set_secret( $provider, $account, $secret ) {
		global $wpdb;
		$wpdb->update(
			self::table(),
			array( 'token' => Secret::lock( $secret ) ),
			array(
				'provider' => $provider,
				'account'  => $account,
			)
		);
		self::$rows = null;
	}

	/**
	 * Remove an account and the reviews imported into it. The account on the
	 * platform and the plugin's settings are not touched.
	 *
	 * @param int $id Row id.
	 * @return void
	 */
	public static function delete( $id ) {
		global $wpdb;
		$wpdb->delete( self::table(), array( 'id' => (int) $id ) );
		ReviewIndex::delete( 0, (int) $id );
		self::$rows = null;
	}

	/**
	 * Offer the default Place ID as a source.
	 *
	 * @param string $place_id Place ID.
	 * @return void
	 */
	public static function remember_default_place( $place_id ) {
		if ( '' !== trim( $place_id ) ) {
			self::add( 'google', trim( $place_id ) );
		}
	}
}
