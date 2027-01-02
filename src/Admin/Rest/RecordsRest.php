<?php
/**
 * REST: the site's own reviews and, in BizReview Pro, rating badges.
 *
 * Both are posts with meta fields. The fields are declared in
 * src/Admin/Views/Records; the ids are the meta keys the templates read.
 *
 * @package BizReview
 */

namespace ThemeAtelier\BizReview\Admin\Rest;

use ThemeAtelier\BizReview\Admin\Schema\SchemaRegistry;
use ThemeAtelier\BizReview\Admin\Views\Records\CustomReview;
use ThemeAtelier\BizReview\Edition\Edition;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Record endpoints: /records/reviews and /records/badges.
 */
class RecordsRest extends AbstractRestController {

	const TAXONOMY = 'review_category';
	const LIVE     = array( 'publish', 'draft', 'pending', 'private', 'future' );

	/**
	 * Routes.
	 *
	 * @return void
	 */
	public function register_routes() {
		$base = '/records/(?P<type>' . implode( '|', array_keys( Edition::record_types() ) ) . ')';
		$this->route(
			$base,
			'GET',
			'index',
			array(
				'page'     => array(
					'type'    => 'integer',
					'default' => 1,
					'minimum' => 1,
				),
				'search'   => array(
					'type'              => 'string',
					'default'           => '',
					'sanitize_callback' => 'sanitize_text_field',
				),
				'status'   => array(
					'type'    => 'string',
					'default' => 'all',
					'enum'    => array( 'all', 'publish', 'draft', 'trash' ),
				),
				'category' => array(
					'type'    => 'integer',
					'default' => 0,
				),
			)
		);
		$this->route( $base, 'POST', 'create', $this->record_args() );
		$this->route(
			$base . '/bulk',
			'POST',
			'bulk',
			array(
				'ids'    => array(
					'type'     => 'array',
					'items'    => array( 'type' => 'integer' ),
					'required' => true,
					'maxItems' => 200,
				),
				'action' => array(
					'type'     => 'string',
					'required' => true,
					'enum'     => array( 'publish', 'draft', 'trash', 'restore', 'delete', 'category' ),
				),
				'category' => array(
					'type'    => 'integer',
					'default' => 0,
				),
			)
		);
		$this->route( $base . '/(?P<id>\d+)', 'GET', 'get' );
		$this->route( $base . '/(?P<id>\d+)', 'POST', 'update', $this->record_args() );
	}

	/**
	 * Parameters of a saved record.
	 *
	 * @return array
	 */
	private function record_args() {
		return array(
			'title'      => array(
				'type'              => 'string',
				'sanitize_callback' => 'sanitize_text_field',
			),
			'status'     => array(
				'type' => 'string',
				'enum' => array( 'publish', 'draft' ),
			),
			'values'     => array( 'type' => 'object' ),
			'categories' => array(
				'type'  => 'array',
				'items' => array( 'type' => 'integer' ),
			),
		);
	}

	/**
	 * Post type and fields of a type.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return array { post_type, fields }
	 */
	private function type( $request ) {
		$types = Edition::record_types();
		$class = $types[ $request->get_param( 'type' ) ];
		return array( $class::POST_TYPE, SchemaRegistry::by_id( $class::fields() ) );
	}

	/**
	 * The post of the request, or null when it is not one of ours.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_Post|null
	 */
	private function find( $request ) {
		list( $post_type ) = $this->type( $request );
		$post              = get_post( (int) $request->get_param( 'id' ) );
		return $post && $post_type === $post->post_type && 'auto-draft' !== $post->post_status ? $post : null;
	}

	/**
	 * Error for a missing record.
	 *
	 * @return \WP_Error
	 */
	private function missing() {
		return $this->fail( __( 'This entry does not exist any more.', 'bizreview' ), 404 );
	}

	/**
	 * List.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return array
	 */
	public function index( $request ) {
		list( $post_type ) = $this->type( $request );
		$status            = $request->get_param( 'status' );
		$args              = array(
			'post_type'      => $post_type,
			'post_status'    => 'all' === $status ? self::LIVE : $status,
			'posts_per_page' => 20,
			'paged'          => $request->get_param( 'page' ),
			's'              => $request->get_param( 'search' ),
			'orderby'        => array(
				'date' => 'DESC',
				'ID'   => 'DESC',
			),
		);
		if ( 'bizreview' === $post_type && $request->get_param( 'category' ) ) {
			$args['tax_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- One small admin list.
				array(
					'taxonomy' => self::TAXONOMY,
					'terms'    => $request->get_param( 'category' ),
				),
			);
		}
		$query  = new \WP_Query( $args );
		$counts = wp_count_posts( $post_type );
		$all    = 0;
		foreach ( self::LIVE as $live ) {
			$all += (int) $counts->$live;
		}
		return array(
			'items'  => array_map( array( $this, 'row' ), $query->posts ),
			'total'  => (int) $query->found_posts,
			'pages'  => (int) $query->max_num_pages,
			'counts' => array(
				'all'     => $all,
				'publish' => (int) $counts->publish,
				'draft'   => (int) $counts->draft,
				'trash'   => (int) $counts->trash,
			),
		);
	}

	/**
	 * One list row.
	 *
	 * @param \WP_Post $post Post.
	 * @return array
	 */
	public function row( $post ) {
		$badge = CustomReview::POST_TYPE !== $post->post_type;
		$meta  = static function ( $key ) use ( $post ) {
			return (string) get_post_meta( $post->ID, $key, true );
		};
		$terms = $badge ? array() : get_the_terms( $post, self::TAXONOMY );
		$image = wp_get_attachment_image_url( (int) $meta( $badge ? 'bizreviewplatform_pic' : 'bizreviewreviewer_pic' ), 'thumbnail' );
		return array(
			'id'         => $post->ID,
			'title'      => '' !== $post->post_title ? $post->post_title : __( '(no title)', 'bizreview' ),
			'status'     => $post->post_status,
			'date'       => get_the_date( '', $post ),
			'name'       => $meta( $badge ? 'bizreviewplarform_name' : 'bizreviewreviewer_name' ),
			'platform'   => $meta( $badge ? 'bizreviewbadges_platform' : 'bizreviewreview_platform' ),
			'rating'     => $meta( $badge ? 'bizreviewratings' : 'bizreviewreview_rating' ),
			'image'      => $image ? $image : '',
			'categories' => is_array( $terms ) ? wp_list_pluck( $terms, 'name' ) : array(),
		);
	}

	/**
	 * One record for the editor.
	 *
	 * @param \WP_Post $post   Post.
	 * @param array    $fields Fields by id.
	 * @return array
	 */
	private function record( $post, array $fields ) {
		$values = array();
		foreach ( $fields as $id => $field ) {
			$value = get_post_meta( $post->ID, $id, true );
			if ( 'media' === $field['type'] ) {
				$url           = $value ? wp_get_attachment_image_url( (int) $value, 'thumbnail' ) : '';
				$values[ $id ] = $url ? array(
					'id'  => (int) $value,
					'url' => $url,
				) : '';
			} else {
				$values[ $id ] = is_scalar( $value ) ? (string) $value : '';
			}
		}
		$terms = CustomReview::POST_TYPE === $post->post_type ? wp_get_object_terms( $post->ID, self::TAXONOMY, array( 'fields' => 'ids' ) ) : array();
		return array(
			'id'         => $post->ID,
			'title'      => $post->post_title,
			'status'     => $post->post_status,
			'values'     => (object) $values,
			'categories' => is_array( $terms ) ? $terms : array(),
		);
	}

	/**
	 * GET one.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return array|\WP_Error
	 */
	public function get( $request ) {
		$post = $this->find( $request );
		return $post ? $this->record( $post, $this->type( $request )[1] ) : $this->missing();
	}

	/**
	 * Create.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return array|\WP_Error
	 */
	public function create( $request ) {
		list( $post_type ) = $this->type( $request );
		return $this->save( $request, array( 'post_type' => $post_type ) );
	}

	/**
	 * Update. Only what is sent is changed.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return array|\WP_Error
	 */
	public function update( $request ) {
		$post = $this->find( $request );
		if ( ! $post ) {
			return $this->missing();
		}
		if ( ! current_user_can( 'edit_post', $post->ID ) ) {
			return $this->fail( __( 'You are not allowed to do this.', 'bizreview' ), 403 );
		}
		return $this->save( $request, array( 'ID' => $post->ID ) );
	}

	/**
	 * Write the post, its meta fields and its categories.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @param array            $post    Post data to start with.
	 * @return array|\WP_Error
	 */
	private function save( $request, array $post ) {
		list( $post_type, $fields ) = $this->type( $request );

		$input  = array_intersect_key( (array) $request->get_param( 'values' ), $fields );
		$title  = $request->get_param( 'title' );
		$status = $request->get_param( 'status' );
		$name   = CustomReview::POST_TYPE !== $post_type ? 'bizreviewplarform_name' : 'bizreviewreviewer_name';

		if ( null !== $title ) {
			// The title is only seen in the admin: fall back to the name.
			$title              = '' === trim( $title ) && isset( $input[ $name ] ) && is_scalar( $input[ $name ] ) ? sanitize_text_field( (string) $input[ $name ] ) : trim( $title );
			$post['post_title'] = wp_slash( $title );
		}
		if ( null !== $status ) {
			$post['post_status'] = $status;
		}

		$id = isset( $post['ID'] ) ? wp_update_post( $post, true ) : wp_insert_post( $post, true );
		if ( is_wp_error( $id ) ) {
			return $this->fail( $id->get_error_message() );
		}

		foreach ( $input as $key => $value ) {
			if ( 'media' === $fields[ $key ]['type'] ) {
				$image = is_array( $value ) && isset( $value['id'] ) ? absint( $value['id'] ) : 0;
				$clean = $image && wp_attachment_is_image( $image ) ? (string) $image : '';
			} else {
				$clean = SchemaRegistry::sanitize( $fields[ $key ], $value );
			}
			// update_post_meta() expects slashed data.
			update_post_meta( $id, $key, wp_slash( $clean ) );
		}
		if ( CustomReview::POST_TYPE === $post_type && null !== $request->get_param( 'categories' ) ) {
			wp_set_object_terms( $id, array_map( 'intval', $request->get_param( 'categories' ) ), self::TAXONOMY );
		}

		return $this->record( get_post( $id ), $fields );
	}

	/**
	 * Change several records at once.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return array|\WP_Error
	 */
	public function bulk( $request ) {
		list( $post_type ) = $this->type( $request );
		$action            = $request->get_param( 'action' );
		$done              = 0;
		$category          = (int) $request->get_param( 'category' );
		if ( 'category' === $action && ( CustomReview::POST_TYPE !== $post_type || ! term_exists( $category, self::TAXONOMY ) ) ) {
			return $this->fail( __( 'This category does not exist any more.', 'bizreview' ), 404 );
		}

		// Restore to the status before the trash, not to "draft".
		add_filter( 'wp_untrash_post_status', 'wp_untrash_post_set_previous_status', 10, 3 );
		foreach ( array_unique( $request->get_param( 'ids' ) ) as $id ) {
			if ( get_post_type( $id ) !== $post_type || ! current_user_can( 'delete_post', $id ) ) {
				continue;
			}
			switch ( $action ) {
				case 'trash':
					$ok = wp_trash_post( $id );
					break;
				case 'category':
					// Added to the categories the review already has.
					$ok = ! is_wp_error( wp_set_object_terms( $id, $category, self::TAXONOMY, true ) );
					break;
				case 'restore':
					$ok = wp_untrash_post( $id );
					break;
				case 'delete':
					$ok = wp_delete_post( $id, true );
					break;
				default:
					$ok = wp_update_post(
						array(
							'ID'          => $id,
							'post_status' => $action,
						)
					);
			}
			$done += $ok ? 1 : 0;
		}
		remove_filter( 'wp_untrash_post_status', 'wp_untrash_post_set_previous_status', 10 );
		return array( 'done' => $done );
	}
}
