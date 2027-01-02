<?php
/**
 * REST: the reviews inbox, every stored review in one list.
 *
 * @package BizReview
 */

namespace ThemeAtelier\BizReview\Admin\Rest;

use ThemeAtelier\BizReview\Collect\Form;
use ThemeAtelier\BizReview\Core\ReviewIndex;
use ThemeAtelier\BizReview\Core\SourceStore;
use ThemeAtelier\BizReview\Sources\Registry;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Inbox endpoints.
 */
class ReviewsRest extends AbstractRestController {

	const PER_PAGE = 20;
	const EXPORT   = 500;
	const WAITING  = array( 'pending', 'draft' );

	/**
	 * Routes.
	 *
	 * @return void
	 */
	public function register_routes() {
		$filters = array(
			'page'     => array(
				'type'    => 'integer',
				'default' => 1,
				'minimum' => 1,
			),
			'view'     => array(
				'type'    => 'string',
				'default' => 'all',
				'enum'    => array( 'all', 'shown', 'waiting', 'hidden' ),
			),
			'provider' => array(
				'type'    => 'string',
				'default' => '',
				'enum'    => array_merge( array( '' ), array_keys( $this->providers() ) ),
			),
			'source'   => array(
				'type'    => 'integer',
				'default' => 0,
			),
			'rating'   => array(
				'type'    => 'integer',
				'default' => 0,
				'minimum' => 0,
				'maximum' => 5,
			),
			'search'   => array(
				'type'              => 'string',
				'default'           => '',
				'sanitize_callback' => 'sanitize_text_field',
			),
		);
		$this->route( '/inbox', 'GET', 'index', $filters );
		$this->route( '/inbox/export', 'GET', 'export', $filters );
		$this->route(
			'/inbox/(?P<id>\d+)',
			'POST',
			'update',
			array(
				'action' => array(
					'type'     => 'string',
					'required' => true,
					'enum'     => array( 'hide', 'show', 'pin', 'unpin', 'approve', 'unapprove' ),
				),
			)
		);
	}

	/**
	 * Providers whose reviews are stored: id => name.
	 *
	 * @return array
	 */
	private function providers() {
		$names = array();
		foreach ( Registry::all() as $id => $provider ) {
			if ( $provider->rules()['store'] && $provider->available() ) {
				$names[ $id ] = $provider->label();
			}
		}
		return $names;
	}

	/**
	 * Providers the filter offers: imports only when there is a source.
	 *
	 * @return array
	 */
	private function used_providers() {
		return array_intersect_key( $this->providers(), array_flip( array_column( SourceStore::all(), 'provider' ) ) );
	}

	/**
	 * Conditions of a tab.
	 *
	 * @param string $view Tab.
	 * @return array Arguments of ReviewIndex::find().
	 */
	private static function view( $view ) {
		$views = array(
			'all'     => array(),
			'shown'   => array(
				'status' => 'publish',
				'hidden' => false,
			),
			'waiting' => array( 'status' => self::WAITING ),
			'hidden'  => array( 'hidden' => true ),
		);
		return $views[ $view ];
	}

	/**
	 * Chosen filters.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return array Arguments of ReviewIndex::find().
	 */
	private static function filter( $request ) {
		$filter = array(
			'provider' => $request->get_param( 'provider' ),
			'rating'   => $request->get_param( 'rating' ),
			'search'   => $request->get_param( 'search' ),
		);
		if ( $request->get_param( 'source' ) ) {
			$filter['source_id'] = $request->get_param( 'source' );
		}
		return $filter;
	}

	/**
	 * Reviews for a CSV file, in the columns the import understands. Email
	 * addresses stay out of it.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return array
	 */
	public function export( $request ) {
		$rows  = ReviewIndex::find(
			self::filter( $request ) + self::view( $request->get_param( 'view' ) ) + array(
				'limit'  => self::EXPORT,
				'offset' => ( $request->get_param( 'page' ) - 1 ) * self::EXPORT,
			)
		);
		$names = $this->providers();
		return array(
			'columns' => array( 'Name', 'Rating', 'Title', 'Review', 'Date', 'Reply', 'Link', 'Platform', 'Product', 'Status' ),
			'rows'    => array_map(
				static function ( $row ) use ( $names ) {
					return array(
						$row['author'],
						(string) (float) $row['rating'],
						$row['title'],
						$row['content'],
						substr( (string) $row['reviewed_at'], 0, 10 ),
						$row['reply'],
						$row['url'],
						isset( $names[ $row['provider'] ] ) ? $names[ $row['provider'] ] : $row['provider'],
						$row['item_id'] ? html_entity_decode( get_the_title( (int) $row['item_id'] ), ENT_QUOTES, 'UTF-8' ) : '',
						(int) $row['hidden'] ? 'hidden' : ( 'publish' === $row['status'] ? 'shown' : 'waiting' ),
					);
				},
				$rows
			),
			'more'    => count( $rows ) === self::EXPORT,
		);
	}

	/**
	 * List.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return array
	 */
	public function index( $request ) {
		// Where WP-Cron is off, opening the list moves the copying forward.
		ReviewIndex::batch();
		$filter = self::filter( $request );
		$source = $request->get_param( 'source' ) ? SourceStore::get( $request->get_param( 'source' ) ) : null;
		$counts = array();
		foreach ( array( 'all', 'shown', 'waiting', 'hidden' ) as $view ) {
			$counts[ $view ] = ReviewIndex::stats( $filter + self::view( $view ) )['count'];
		}
		$view = $request->get_param( 'view' );
		$rows = ReviewIndex::find(
			$filter + self::view( $view ) + array(
				'limit'  => self::PER_PAGE,
				'offset' => ( $request->get_param( 'page' ) - 1 ) * self::PER_PAGE,
			)
		);
		return array(
			'items'     => array_map( array( $this, 'row' ), $rows ),
			'total'     => $counts[ $view ],
			'pages'     => (int) ceil( $counts[ $view ] / self::PER_PAGE ),
			'counts'    => $counts,
			'providers' => $this->used_providers(),
			'source'    => $source ? WidgetsRest::source_name( $source ) : '',
			'copying'   => ! ReviewIndex::complete(),
		);
	}

	/**
	 * One list row.
	 *
	 * @param array $row Index row.
	 * @return array
	 */
	public function row( array $row ) {
		$names = $this->providers();
		$own   = 'own' === $row['provider'];
		$file  = (int) $row['source_id'] > 0;
		$image = $own && $row['avatar'] ? wp_get_attachment_image_url( (int) $row['avatar'], 'thumbnail' ) : ( $file ? $row['avatar'] : '' );
		return array(
			'id'       => (int) $row['id'],
			'author'   => '' !== $row['author'] ? $row['author'] : __( '(no name)', 'bizreview' ),
			'image'    => $image ? $image : '',
			'rating'   => (float) $row['rating'],
			'text'     => $row['content'],
			'provider' => isset( $names[ $row['provider'] ] ) ? $names[ $row['provider'] ] : $row['provider'],
			'item'     => $row['item_id'] ? html_entity_decode( get_the_title( (int) $row['item_id'] ), ENT_QUOTES, 'UTF-8' ) : '',
			'date'     => $row['reviewed_at'] ? mysql2date( get_option( 'date_format' ), $row['reviewed_at'] ) : '',
			'waiting'  => in_array( $row['status'], self::WAITING, true ),
			'hidden'   => (bool) (int) $row['hidden'],
			'pinned'   => (bool) (int) $row['pinned'],
			'edit'     => $own ? '/reviews/' . (int) $row['object_id'] : '',
			'imported' => $file,
			'email'    => $own ? (string) get_post_meta( (int) $row['object_id'], Form::EMAIL, true ) : '',
			'link'     => $own || $file ? '' : admin_url( 'comment.php?action=editcomment&c=' . (int) $row['object_id'] ),
		);
	}

	/**
	 * Hide, show, approve or unapprove. Approving changes the review itself;
	 * hiding only keeps it out of widgets.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return array|\WP_Error
	 */
	public function update( $request ) {
		$row = ReviewIndex::get( (int) $request->get_param( 'id' ) );
		if ( ! $row ) {
			return $this->fail( __( 'This review does not exist any more.', 'bizreview' ), 404 );
		}
		$object = (int) $row['object_id'];
		$action = $request->get_param( 'action' );
		if ( 'hide' === $action || 'show' === $action ) {
			ReviewIndex::hide( $row['id'], 'hide' === $action );
		} elseif ( 'pin' === $action || 'unpin' === $action ) {
			ReviewIndex::pin( $row['id'], 'pin' === $action );
		} elseif ( (int) $row['source_id'] > 0 ) {
			return $this->fail( __( 'Imported reviews can be hidden or deleted.', 'bizreview' ) );
		} elseif ( 'own' === $row['provider'] ) {
			if ( ! current_user_can( 'edit_post', $object ) ) {
				return $this->fail( __( 'You are not allowed to do this.', 'bizreview' ), 403 );
			}
			wp_update_post(
				array(
					'ID'          => $object,
					'post_status' => 'approve' === $action ? 'publish' : 'draft',
				)
			);
		} else {
			if ( ! current_user_can( 'edit_comment', $object ) ) {
				return $this->fail( __( 'You are not allowed to do this.', 'bizreview' ), 403 );
			}
			wp_set_comment_status( $object, 'approve' === $action ? 'approve' : 'hold' );
		}
		ReviewIndex::flush();
		$row = ReviewIndex::get( $row['id'] );
		return $row ? $this->row( $row ) : $this->fail( __( 'This review does not exist any more.', 'bizreview' ), 404 );
	}
}
