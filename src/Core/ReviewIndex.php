<?php
/**
 * One table with every review the site may store, so reviews from different
 * places can be searched, filtered and shown together.
 *
 * It is a copy. The site's own reviews stay posts and WooCommerce reviews
 * stay comments; whenever one changes its row is written again, and the whole
 * index can be rebuilt. Only "hidden" and "pinned" live here alone.
 * Reviews from the Google Places API are never stored.
 *
 * @package BizReview
 */

namespace ThemeAtelier\BizReview\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL, WordPress.DB.PreparedSQLPlaceholders -- The plugin's own table; every value is prepared in where().

/**
 * Review index.
 */
class ReviewIndex {

	const OPTION = 'bizreview_index';
	const CRON   = 'bizreview_index_batch';
	const WEEKLY = 'bizreview_index_weekly';
	const BATCH  = 200;

	/**
	 * Changed objects of this request: "own:12" => array( 'own', 12 ).
	 *
	 * @var array
	 */
	private static $changed = array();

	/**
	 * Hook in.
	 *
	 * @return void
	 */
	public static function init() {
		$own = static function ( $id ) {
			self::changed( 'own', $id );
		};
		add_action( 'save_post_' . OwnReviews::TYPE, $own );
		add_action(
			'before_delete_post',
			static function ( $id ) {
				if ( OwnReviews::TYPE === get_post_type( $id ) ) {
					self::changed( 'own', $id );
				}
			}
		);
		$own_meta = static function ( $meta_id, $id, $key ) {
			if ( 0 === strpos( (string) $key, OwnReviews::PREFIX ) && OwnReviews::TYPE === get_post_type( $id ) ) {
				self::changed( 'own', $id );
			}
		};
		foreach ( array( 'added_post_meta', 'updated_post_meta', 'deleted_post_meta' ) as $hook ) {
			add_action( $hook, $own_meta, 10, 3 );
		}

		$woo = static function ( $id ) {
			self::changed( 'woocommerce', $id );
		};
		foreach ( array( 'comment_post', 'edit_comment', 'wp_set_comment_status', 'deleted_comment', 'trashed_comment', 'untrashed_comment', 'spammed_comment', 'unspammed_comment' ) as $hook ) {
			add_action( $hook, $woo );
		}
		$woo_meta = static function ( $meta_id, $id, $key ) {
			if ( 'rating' === $key ) {
				self::changed( 'woocommerce', $id );
			}
		};
		add_action( 'added_comment_meta', $woo_meta, 10, 3 );
		add_action( 'updated_comment_meta', $woo_meta, 10, 3 );

		add_action( 'shutdown', array( __CLASS__, 'flush' ) );
		add_action( self::CRON, array( __CLASS__, 'batch' ) );
		add_action( self::WEEKLY, array( __CLASS__, 'rebuild' ) );
		add_action( 'init', array( __CLASS__, 'schedule' ), 20 );
	}

	/**
	 * Table name.
	 *
	 * @return string
	 */
	public static function table() {
		global $wpdb;
		return $wpdb->prefix . 'bizreview_reviews';
	}

	/**
	 * Note a changed review. Its fields are saved one by one, so the row is
	 * written once, at the end of the request.
	 *
	 * @param string $provider "own" or "woocommerce".
	 * @param int    $id       Post or comment ID.
	 * @return void
	 */
	public static function changed( $provider, $id ) {
		self::$changed[ $provider . ':' . (int) $id ] = array( $provider, (int) $id );
	}

	/**
	 * Write the rows of the changed reviews.
	 *
	 * @return void
	 */
	public static function flush() {
		$changed       = self::$changed;
		self::$changed = array();
		if ( ! $changed || ! Installer::ready() ) {
			return;
		}
		foreach ( $changed as $item ) {
			self::sync( $item[0], $item[1] );
		}
	}

	/**
	 * Write or remove the row of one review.
	 *
	 * @param string $provider "own" or "woocommerce".
	 * @param int    $id       Post or comment ID.
	 * @return void
	 */
	private static function sync( $provider, $id ) {
		global $wpdb;
		$row = 'own' === $provider ? OwnReviews::row( $id ) : WooReviews::row( $id );
		$key = array(
			'provider'    => $provider,
			'source_id'   => 0,
			'external_id' => (string) $id,
		);
		if ( null === $row ) {
			$wpdb->delete( self::table(), $key );
			return;
		}
		$row['author'] = function_exists( 'mb_substr' ) ? mb_substr( $row['author'], 0, 191 ) : substr( $row['author'], 0, 191 );
		$found         = $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . self::table() . ' WHERE provider = %s AND source_id = 0 AND external_id = %s', $provider, (string) $id ) );
		if ( $found ) {
			$wpdb->update( self::table(), $row, array( 'id' => $found ) );
			return;
		}
		$wpdb->insert(
			self::table(),
			$key + $row + array(
				'title'  => '',
				'url'    => '',
				'photos' => '',
				'reply'  => '',
			)
		);
	}

	/**
	 * Providers copied into the index and where the copying stands: the last
	 * ID done, or "done".
	 *
	 * @return array
	 */
	private static function progress() {
		$progress = get_option( self::OPTION, array() );
		$progress = is_array( $progress ) ? $progress : array();
		return array_merge(
			array(
				'own'         => 0,
				'woocommerce' => 0,
			),
			$progress
		);
	}

	/**
	 * Whether a provider's reviews can be read now.
	 *
	 * @param string $provider Provider.
	 * @return bool
	 */
	private static function readable( $provider ) {
		return 'own' === $provider || class_exists( 'WooCommerce', false );
	}

	/**
	 * Whether every readable review has been copied.
	 *
	 * @return bool
	 */
	public static function complete() {
		foreach ( self::progress() as $provider => $state ) {
			if ( 'done' !== $state && self::readable( $provider ) ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * Start copying everything again, in the background.
	 *
	 * @return void
	 */
	public static function rebuild() {
		update_option(
			self::OPTION,
			array(
				'own'         => 0,
				'woocommerce' => 0,
			)
		);
	}

	/**
	 * Keep the background job going until everything is copied, and check
	 * once a week: reviews may have changed while the plugin was off.
	 *
	 * @return void
	 */
	public static function schedule() {
		if ( ! Installer::ready() ) {
			return;
		}
		if ( ! self::complete() && ! wp_next_scheduled( self::CRON ) ) {
			wp_schedule_single_event( time(), self::CRON );
		}
		if ( ! wp_next_scheduled( self::WEEKLY ) ) {
			wp_schedule_event( time() + WEEK_IN_SECONDS, 'weekly', self::WEEKLY );
		}
	}

	/**
	 * Copy the next reviews of every provider that is not done.
	 *
	 * @return void
	 */
	public static function batch() {
		global $wpdb;
		if ( ! Installer::ready() || get_transient( 'bizreview_index_lock' ) ) {
			return;
		}
		set_transient( 'bizreview_index_lock', 1, MINUTE_IN_SECONDS );
		$progress = self::progress();
		foreach ( $progress as $provider => $last ) {
			if ( 'done' === $last || ! self::readable( $provider ) ) {
				continue;
			}
			if ( 0 === (int) $last ) {
				self::remove_orphans( $provider );
			}
			if ( 'own' === $provider ) {
				$ids = $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = %s AND ID > %d ORDER BY ID LIMIT %d", OwnReviews::TYPE, $last, self::BATCH ) );
				_prime_post_caches( $ids );
			} else {
				$ids = $wpdb->get_col( $wpdb->prepare( "SELECT c.comment_ID FROM {$wpdb->comments} c JOIN {$wpdb->posts} p ON p.ID = c.comment_post_ID AND p.post_type = 'product' WHERE c.comment_ID > %d AND c.comment_parent = 0 ORDER BY c.comment_ID LIMIT %d", $last, self::BATCH ) );
				_prime_comment_caches( $ids );
			}
			foreach ( $ids as $id ) {
				self::sync( $provider, (int) $id );
			}
			$progress[ $provider ] = count( $ids ) < self::BATCH ? 'done' : (int) end( $ids );
		}
		update_option( self::OPTION, $progress );
		delete_transient( 'bizreview_index_lock' );
		if ( ! self::complete() && ! wp_next_scheduled( self::CRON ) ) {
			wp_schedule_single_event( time() + 1, self::CRON );
		}
	}

	/**
	 * Remove rows whose post or comment is gone.
	 *
	 * @param string $provider Provider.
	 * @return void
	 */
	private static function remove_orphans( $provider ) {
		global $wpdb;
		$table = self::table();
		$join  = 'own' === $provider ? "{$wpdb->posts} o ON o.ID = r.object_id" : "{$wpdb->comments} o ON o.comment_ID = r.object_id";
		$empty = 'own' === $provider ? 'o.ID' : 'o.comment_ID';
		$wpdb->query( $wpdb->prepare( "DELETE r FROM $table r LEFT JOIN $join WHERE r.provider = %s AND $empty IS NULL", $provider ) );
	}

	/**
	 * Conditions of a query.
	 *
	 * @param array $args See find().
	 * @return string SQL, prepared.
	 */
	private static function where( array $args ) {
		global $wpdb;
		$where = array( '1=1' );
		if ( ! empty( $args['provider'] ) ) {
			$where[] = $wpdb->prepare( 'provider = %s', $args['provider'] );
		}
		if ( isset( $args['source_id'] ) ) {
			$where[] = $wpdb->prepare( 'source_id = %d', $args['source_id'] );
		}
		foreach ( array(
			'words'    => array( 'LIKE', ' OR ' ),
			'no_words' => array( 'NOT LIKE', ' AND ' ),
		) as $key => $how ) {
			$parts = array();
			foreach ( isset( $args[ $key ] ) ? $args[ $key ] : array() as $word ) {
				$parts[] = $wpdb->prepare( "CONCAT(title,' ',content) {$how[0]} %s", '%' . $wpdb->esc_like( $word ) . '%' );
			}
			if ( $parts ) {
				$where[] = '(' . implode( $how[1], $parts ) . ')';
			}
		}
		if ( ! empty( $args['status'] ) ) {
			$status  = (array) $args['status'];
			$where[] = $wpdb->prepare( 'status IN (' . implode( ',', array_fill( 0, count( $status ), '%s' ) ) . ')', $status );
		}
		if ( isset( $args['hidden'] ) ) {
			$where[] = $wpdb->prepare( 'hidden = %d', $args['hidden'] ? 1 : 0 );
		}
		if ( ! empty( $args['min_rating'] ) && $args['min_rating'] > 1 ) {
			$where[] = $wpdb->prepare( 'rating >= %f', $args['min_rating'] );
		}
		if ( ! empty( $args['rating'] ) ) {
			$where[] = $wpdb->prepare( 'ROUND(rating) = %d', $args['rating'] );
		}
		if ( ! empty( $args['with_text'] ) ) {
			$where[] = "content <> ''";
		}
		if ( ! empty( $args['min_length'] ) ) {
			$where[] = $wpdb->prepare( 'CHAR_LENGTH(content) >= %d', $args['min_length'] );
		}
		if ( ! empty( $args['not_objects'] ) ) {
			$where[] = 'object_id NOT IN (' . implode( ',', array_map( 'intval', $args['not_objects'] ) ) . ')';
		}
		if ( ! empty( $args['item_id'] ) ) {
			$where[] = $wpdb->prepare( 'item_id = %d', $args['item_id'] );
		}
		if ( ! empty( $args['category'] ) ) {
			$where[] = $wpdb->prepare( "object_id IN (SELECT tr.object_id FROM {$wpdb->term_relationships} tr JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id WHERE tt.taxonomy = %s AND tt.term_id IN (" . implode( ',', array_map( 'intval', (array) $args['category'] ) ) . '))', OwnReviews::TAXONOMY );
		}
		if ( isset( $args['search'] ) && '' !== $args['search'] ) {
			$like    = '%' . $wpdb->esc_like( $args['search'] ) . '%';
			$where[] = $wpdb->prepare( '(author LIKE %s OR content LIKE %s)', $like, $like );
		}
		return implode( ' AND ', $where );
	}

	/**
	 * Rows.
	 *
	 * @param array $args provider, source_id, words, no_words, status, hidden, min_rating, rating,
	 *                    with_text, min_length, item_id, category (one or several), not_objects, search, sort, pinned_first, limit, offset.
	 * @return array[]
	 */
	public static function find( array $args ) {
		global $wpdb;
		if ( ! Installer::ready() ) {
			return array();
		}
		$orders = array(
			'highest' => 'rating DESC, reviewed_at DESC, id DESC',
			'lowest'  => 'rating ASC, reviewed_at DESC, id DESC',
		);
		$sort   = isset( $args['sort'], $orders[ $args['sort'] ] ) ? $orders[ $args['sort'] ] : 'reviewed_at DESC, id DESC';
		$sort   = empty( $args['pinned_first'] ) ? $sort : 'pinned DESC, ' . $sort;
		$limit  = isset( $args['limit'] ) ? max( 1, (int) $args['limit'] ) : 20;
		$offset = isset( $args['offset'] ) ? max( 0, (int) $args['offset'] ) : 0;
		return (array) $wpdb->get_results( 'SELECT * FROM ' . self::table() . ' WHERE ' . self::where( $args ) . " ORDER BY $sort LIMIT $limit OFFSET $offset", ARRAY_A );
	}

	/**
	 * Number of rows and average of the rated ones.
	 *
	 * @param array $args See find().
	 * @return array { count, rating }
	 */
	public static function stats( array $args ) {
		global $wpdb;
		$row = Installer::ready() ? $wpdb->get_row( 'SELECT COUNT(*) AS count, AVG(NULLIF(rating,0)) AS rating FROM ' . self::table() . ' WHERE ' . self::where( $args ), ARRAY_A ) : null;
		return array(
			'count'  => $row ? (int) $row['count'] : 0,
			'rating' => $row ? round( (float) $row['rating'], 1 ) : 0,
		);
	}

	/**
	 * One row.
	 *
	 * @param int $id Row ID.
	 * @return array|null
	 */
	public static function get( $id ) {
		global $wpdb;
		return Installer::ready() ? $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::table() . ' WHERE id = %d', $id ), ARRAY_A ) : null;
	}

	/**
	 * Hide a review from widgets, or show it again.
	 *
	 * @param int  $id     Row ID.
	 * @param bool $hidden Hide.
	 * @return void
	 */
	public static function hide( $id, $hidden ) {
		global $wpdb;
		$wpdb->update( self::table(), array( 'hidden' => $hidden ? 1 : 0 ), array( 'id' => (int) $id ) );
	}

	/**
	 * Show a review before the others of its widget, or stop doing so.
	 *
	 * @param int  $id     Row ID.
	 * @param bool $pinned Whether it comes first.
	 * @return void
	 */
	public static function pin( $id, $pinned ) {
		global $wpdb;
		$wpdb->update( self::table(), array( 'pinned' => $pinned ? 1 : 0 ), array( 'id' => (int) $id ) );
	}

	/**
	 * Add or refresh an imported review. It lives only here.
	 *
	 * @param string $provider  Provider.
	 * @param int    $source_id Source row.
	 * @param string $external  What identifies the review on its platform.
	 * @param array  $row       Columns.
	 * @return bool True when it is new.
	 */
	public static function store( $provider, $source_id, $external, array $row ) {
		global $wpdb;
		$key   = array(
			'provider'    => $provider,
			'source_id'   => (int) $source_id,
			'external_id' => $external,
		);
		$found = $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . self::table() . ' WHERE provider = %s AND source_id = %d AND external_id = %s', $provider, $source_id, $external ) );
		if ( $found ) {
			$wpdb->update( self::table(), $row, array( 'id' => $found ) );
			return false;
		}
		return (bool) $wpdb->insert(
			self::table(),
			$key + $row + array(
				'title'      => '',
				'content'    => '',
				'author_url' => '',
				'avatar'     => '',
				'url'        => '',
				'photos'     => '',
				'reply'      => '',
				'platform'   => $provider,
			)
		);
	}

	/**
	 * Change columns of a review that lives only here.
	 *
	 * @param int   $id  Row ID.
	 * @param array $row Columns.
	 * @return void
	 */
	public static function change( $id, array $row ) {
		global $wpdb;
		$wpdb->update( self::table(), $row, array( 'id' => (int) $id ) );
	}

	/**
	 * Delete imported reviews: one, or all of a source. Copies of own and
	 * product reviews are never touched.
	 *
	 * @param int $id        Row ID, 0 for all of the source.
	 * @param int $source_id Source row.
	 * @return void
	 */
	public static function delete( $id, $source_id ) {
		global $wpdb;
		if ( (int) $source_id > 0 ) {
			$wpdb->delete( self::table(), $id ? array( 'id' => (int) $id, 'source_id' => (int) $source_id ) : array( 'source_id' => (int) $source_id ) );
		}
	}

	/**
	 * Remove a person from the copies of their product reviews. Asks the
	 * database directly: WooCommerce hides reviews from comment queries.
	 *
	 * @param string $email E-mail address of the reviewer.
	 * @param string $name  Name to show instead.
	 * @return int Rows changed.
	 */
	public static function anonymize( $email, $name ) {
		global $wpdb;
		if ( '' === $email || ! Installer::ready() ) {
			return 0;
		}
		$table = self::table();
		return (int) $wpdb->query( $wpdb->prepare( "UPDATE $table r JOIN {$wpdb->comments} c ON c.comment_ID = r.object_id SET r.author = %s, r.author_url = '' WHERE r.provider = 'woocommerce' AND c.comment_author_email = %s", $name, $email ) );
	}
}
