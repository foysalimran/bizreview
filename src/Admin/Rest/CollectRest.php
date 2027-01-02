<?php
/**
 * REST: collecting reviews – settings, links, and email requests.
 *
 * @package BizReview
 */

namespace ThemeAtelier\BizReview\Admin\Rest;

use ThemeAtelier\BizReview\Admin\Schema\SchemaRegistry;
use ThemeAtelier\BizReview\Collect\Requests;
use ThemeAtelier\BizReview\Collect\Settings;
use ThemeAtelier\BizReview\Core\SourceStore;
use ThemeAtelier\BizReview\Sources\Registry;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Collect endpoints.
 */
class CollectRest extends AbstractRestController {

	const SIZE = 20;

	/**
	 * Routes.
	 *
	 * @return void
	 */
	public function register_routes() {
		$this->route( '/collect', 'GET', 'index' );
		$this->route(
			'/collect',
			'POST',
			'save',
			array(
				'values' => array(
					'type'     => 'object',
					'required' => true,
				),
			)
		);
		$this->route(
			'/collect/requests',
			'GET',
			'requests',
			array(
				'page' => array(
					'type'    => 'integer',
					'default' => 1,
					'minimum' => 1,
				),
			)
		);
		$this->route(
			'/collect/requests',
			'POST',
			'send',
			$this->text_args( array( 'link' ) ) + array(
				'people' => array(
					'type'     => 'array',
					'required' => true,
					'maxItems' => 50,
					'items'    => array( 'type' => 'object' ),
				),
			)
		);
	}

	/**
	 * Settings and links.
	 *
	 * @return array
	 */
	public function index() {
		return array(
			'fields' => SchemaRegistry::client_fields( Settings::fields() ),
			'values' => Settings::all(),
			'links'  => $this->links(),
			'shop'   => class_exists( 'WooCommerce', false ),
			'mail'   => get_option( 'admin_email' ),
		);
	}

	/**
	 * Addresses where customers can write a review.
	 *
	 * @return array[]
	 */
	private function links() {
		$links = array();
		$page  = Settings::get( 'form_page' );
		if ( '' !== $page ) {
			$links[] = array(
				'platform' => 'own',
				'name'     => __( 'Form on your website', 'bizreview' ),
				'url'      => $page,
			);
		}
		foreach ( SourceStore::all() as $source ) {
			$provider = Registry::get( $source['provider'] );
			$url      = $provider->review_link( $source );
			if ( '' !== $url ) {
				$links[] = array(
					'platform' => $source['provider'],
					'name'     => WidgetsRest::source_name( $source ),
					'url'      => $url,
				);
			}
		}
		return $links;
	}

	/**
	 * Save.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return array
	 */
	public function save( $request ) {
		Settings::save( (array) $request->get_param( 'values' ) );
		return $this->index();
	}

	/**
	 * The log.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return array
	 */
	public function requests( $request ) {
		$found = Requests::find( (int) $request->get_param( 'page' ), self::SIZE );
		$words = array(
			'waiting' => __( 'Planned', 'bizreview' ),
			'sent'    => __( 'Sent', 'bizreview' ),
			'failed'  => __( 'Not sent', 'bizreview' ),
			'skipped' => __( 'Skipped', 'bizreview' ),
			'stopped' => __( 'Does not want emails', 'bizreview' ),
			'done'    => __( 'Reviewed', 'bizreview' ),
		);
		return array(
			'total' => $found['total'],
			'pages' => max( 1, (int) ceil( $found['total'] / self::SIZE ) ),
			'items' => array_map(
				static function ( $row ) use ( $words ) {
					$time = 'waiting' === $row['status'] || ! $row['sent_at'] ? $row['due_at'] : $row['sent_at'];
					return array(
						'id'     => (int) $row['id'],
						'email'  => $row['email'],
						'name'   => $row['name'],
						'order'  => (int) $row['order_id'],
						'status' => $row['status'],
						'label'  => isset( $words[ $row['status'] ] ) ? $words[ $row['status'] ] : $row['status'],
						'error'  => $row['error'],
						'date'   => get_date_from_gmt( $time, get_option( 'date_format' ) . ' ' . get_option( 'time_format' ) ),
					);
				},
				$found['items']
			),
		);
	}

	/**
	 * Send requests by hand.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return array|\WP_Error
	 */
	public function send( $request ) {
		$link = esc_url_raw( (string) $request->get_param( 'link' ), array( 'http', 'https' ) );
		if ( '' === $link ) {
			return $this->fail( __( 'Choose where the review should be written.', 'bizreview' ) );
		}
		$people = array_slice( $request->get_param( 'people' ), 0, 50 );
		$count  = array(
			'sent'    => 0,
			'failed'  => 0,
			'skipped' => 0,
		);
		$error  = '';
		foreach ( $people as $person ) {
			$email = isset( $person['email'] ) ? sanitize_email( (string) $person['email'] ) : '';
			if ( ! is_email( $email ) ) {
				/* translators: %s: what the user typed. */
				return $this->fail( sprintf( __( '“%s” is not an email address. Nothing after it was sent.', 'bizreview' ), sanitize_text_field( isset( $person['email'] ) ? (string) $person['email'] : '' ) ) );
			}
			if ( Requests::stopped( $email ) || Requests::recent( $email ) ) {
				++$count['skipped'];
				continue;
			}
			$row = Requests::add(
				array(
					'email' => $email,
					'name'  => isset( $person['name'] ) ? (string) $person['name'] : '',
					'link'  => $link,
				)
			);
			if ( ! $row ) {
				return $this->fail( __( 'The request could not be saved.', 'bizreview' ), 500 );
			}
			++$count[ Requests::send( $row ) ? 'sent' : 'failed' ];
		}
		return $count;
	}
}
