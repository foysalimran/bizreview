<?php
/**
 * Every social network, and the job that keeps their posts current.
 *
 * @package BizReview
 */

namespace ThemeAtelier\BizReview\Feeds;

use ThemeAtelier\BizReview\Core\SourceStore;
use ThemeAtelier\BizReview\Edition\Edition;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Networks.
 */
class Networks {

	const CRON = 'bizreview_feeds_refresh';

	/**
	 * Hook in.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( self::CRON, array( __CLASS__, 'refresh' ) );
		add_action( Images::CRON, array( Images::class, 'save_all' ) );
		add_action( 'admin_init', array( __CLASS__, 'schedule' ) );
	}

	/**
	 * Networks by provider id.
	 *
	 * @return Network[]
	 */
	public static function all() {
		static $all = null;
		if ( null === $all ) {
			$all = array();
			foreach ( array_merge( array( new Instagram(), new FacebookPage(), new YouTube(), new TikTok(), new XPosts() ), Edition::networks() ) as $network ) {
				$all[ $network->id() ] = $network;
			}
		}
		return $all;
	}

	/**
	 * One network.
	 *
	 * @param string $id Provider id.
	 * @return Network|null
	 */
	public static function get( $id ) {
		$all = self::all();
		return isset( $all[ $id ] ) ? $all[ $id ] : null;
	}

	/**
	 * Network by its own name.
	 *
	 * @param string $platform E.g. "youtube".
	 * @return Network|null
	 */
	public static function of( $platform ) {
		return self::get( 'feed_' . $platform );
	}

	/**
	 * Networks to choose from, each with every way to connect it.
	 *
	 * @return array[] id, name, ways.
	 */
	public static function choices() {
		$list = array();
		foreach ( self::all() as $network ) {
			$home = $network->home();
			if ( ! isset( $list[ $home ] ) ) {
				$list[ $home ] = array(
					'id'   => $home,
					'name' => $network->label(),
					'ways' => array(),
				);
			}
			foreach ( $network->ways() as $way ) {
				$list[ $home ]['ways'][] = $way + array( 'network' => $network );
			}
		}
		foreach ( $list as $home => $network ) {
			$list[ $home ]['ways'] = array_merge( $network['ways'], Edition::locked_ways( $home ) );
		}
		return array_values( $list );
	}

	/**
	 * One way to connect.
	 *
	 * @param string $home Network.
	 * @param string $id   Id of the way.
	 * @return array|null
	 */
	public static function way( $home, $id ) {
		foreach ( self::choices() as $network ) {
			foreach ( $network['ways'] as $way ) {
				if ( $home === $network['id'] && $id === $way['id'] && isset( $way['network'] ) ) {
					return $way;
				}
			}
		}
		return null;
	}

	/**
	 * Network that a sign-in connects.
	 *
	 * @param string $app Sign-in of the connection service.
	 * @return Network|null
	 */
	public static function signed_in_with( $app ) {
		foreach ( self::all() as $network ) {
			if ( in_array( $app, array_column( $network->ways(), 'app' ), true ) ) {
				return $network;
			}
		}
		return null;
	}

	/**
	 * Marks of the networks, for the app.
	 *
	 * @return array[]
	 */
	public static function looks() {
		$looks = array();
		foreach ( self::all() as $network ) {
			$looks[ $network->platform() ] = $network->look();
		}
		return $looks;
	}

	/**
	 * Keep the hourly job while there are accounts.
	 *
	 * @return void
	 */
	public static function schedule() {
		if ( ! wp_next_scheduled( self::CRON ) && SourceStore::feeds() ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'hourly', self::CRON );
		}
	}

	/**
	 * Load the posts of every account again.
	 *
	 * @return void
	 */
	public static function refresh() {
		$sources = SourceStore::feeds();
		if ( ! $sources ) {
			wp_clear_scheduled_hook( self::CRON );
			return;
		}
		foreach ( $sources as $source ) {
			$network = self::get( $source['provider'] );
			$network->renew( $network->keep_alive( $source ) );
		}
		Images::save_all();
	}

	/**
	 * Remove an account with its pictures.
	 *
	 * @param array $source Source.
	 * @return void
	 */
	public static function remove( array $source ) {
		$data = self::get( $source['provider'] )->kept( $source );
		if ( $data ) {
			Images::delete( $data );
		}
		SourceStore::delete( $source['id'] );
		Instagram::tidy();
	}
}
