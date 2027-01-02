<?php
/**
 * REST: connect a platform by signing in, and find a business by its name.
 *
 * @package BizReview
 */

namespace ThemeAtelier\BizReview\Admin\Rest;

use ThemeAtelier\BizReview\Connect\Service;
use ThemeAtelier\BizReview\Core\SourceStore;
use ThemeAtelier\BizReview\Feeds\Images;
use ThemeAtelier\BizReview\Feeds\Network;
use ThemeAtelier\BizReview\Feeds\Networks;
use ThemeAtelier\BizReview\Sources\GoogleBusiness;
use ThemeAtelier\BizReview\Sources\GooglePlaces;
use ThemeAtelier\BizReview\Sources\Registry;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Connect endpoints.
 */
class ConnectRest extends AbstractRestController {

	const MOST = 10;

	/**
	 * Routes.
	 *
	 * @return void
	 */
	public function register_routes() {
		$flow = array(
			'flow' => array(
				'type'     => 'string',
				'required' => true,
				'pattern'  => '^[a-f0-9]{32}$',
			),
		);
		$this->route(
			'/connect/status',
			'GET',
			'status',
			array(
				'fresh' => array(
					'type'    => 'boolean',
					'default' => false,
				),
			)
		);
		$this->route(
			'/connect/start',
			'POST',
			'start',
			array(
				'app' => array(
					'type'     => 'string',
					'enum'     => Service::APPS,
					'required' => true,
				),
				'aim' => array(
					'type'    => 'string',
					'enum'    => array( 'reviews', 'feed' ),
					'default' => 'reviews',
				),
				'back' => array(
					'type'     => 'string',
					'pattern'  => '^/(start|platforms|feeds(/(new|[0-9]+))?|widgets/(new|[0-9]+))$',
					'required' => true,
				),
			)
		);
		$this->route( '/connect/choices', 'GET', 'choices', $flow );
		$this->route(
			'/connect/choose',
			'POST',
			'choose',
			$flow + array(
				'ids' => array(
					'type'     => 'array',
					'items'    => array( 'type' => 'string' ),
					'minItems' => 1,
					'maxItems' => self::MOST,
					'required' => true,
				),
			)
		);
		$this->route( '/google/search', 'POST', 'search', $this->text_args( array( 'q', 'key' ) ) );
	}

	/**
	 * Which sign-ins work.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return array
	 */
	public function status( $request ) {
		return Service::status( $request->get_param( 'fresh' ) );
	}

	/**
	 * What is connected with a sign-in.
	 *
	 * @param string $app One of Service::APPS.
	 * @param string $aim reviews|feed.
	 * @return array|null { id, provider } Null when this edition has none.
	 */
	private static function target( $app, $aim ) {
		if ( 'feed' === $aim ) {
			$network = Networks::signed_in_with( $app );
			return $network ? array(
				'id'       => $network->id(),
				'provider' => $network,
			) : null;
		}
		$id       = 'google' === $app ? GoogleBusiness::ID : $app;
		$provider = Registry::get( $id );
		return $provider && $app === $provider->sign_in() ? array(
			'id'       => $id,
			'provider' => $provider,
		) : null;
	}

	/**
	 * Accounts of a provider that are connected.
	 *
	 * @param string $id Provider id.
	 * @return string[]
	 */
	private static function connected( $id ) {
		$have = array();
		foreach ( array_merge( SourceStore::all(), SourceStore::feeds() ) as $source ) {
			if ( $source['provider'] === $id ) {
				$have[] = $source['account'];
			}
		}
		return $have;
	}

	/**
	 * Begin. The browser leaves this page and comes back to it.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return array|\WP_Error
	 */
	public function start( $request ) {
		$app = $request->get_param( 'app' );
		$aim = $request->get_param( 'aim' );
		if ( ! self::target( $app, $aim ) ) {
			return $this->fail( __( 'This platform cannot be connected here.', 'bizreview' ) );
		}
		return Service::begin( $app, $aim, (string) $request->get_param( 'back' ) );
	}

	/**
	 * What the person who signed in can connect.
	 *
	 * @param string $flow Sign-in.
	 * @return array|\WP_Error { id, provider, list }
	 */
	private function found( $flow ) {
		$done = Service::tokens( $flow );
		if ( is_wp_error( $done ) ) {
			return $this->fail( $done->get_error_message() );
		}
		$target = self::target( $done['app'], $done['aim'] );
		$list   = $target ? $target['provider']->choices( array( 'app' => $done['app'] ) + $done['tokens'] ) : array();
		if ( is_wp_error( $list ) ) {
			return $this->fail( $list->get_error_message() );
		}
		return $target + array( 'list' => $list );
	}

	/**
	 * The list for the app, without the keys.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return array|\WP_Error
	 */
	public function choices( $request ) {
		$found = $this->found( $request->get_param( 'flow' ) );
		if ( is_wp_error( $found ) ) {
			return $found;
		}
		$have  = self::connected( $found['id'] );
		$items = array();
		foreach ( $found['list'] as $choice ) {
			$items[] = array(
				'id'        => $choice['id'],
				'name'      => $choice['name'],
				'detail'    => $choice['detail'],
				'avatar'    => isset( $choice['avatar'] ) ? esc_url_raw( $choice['avatar'] ) : '',
				'connected' => in_array( $choice['id'], $have, true ),
			);
		}
		return array(
			'items'  => $items,
			'most'   => self::MOST,
			'notice' => $found['provider']->notice(),
		);
	}

	/**
	 * Connect what was chosen. Each one is loaded first, and kept only when
	 * that worked.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return array|\WP_Error { ids, names, errors, more: the sign-in while it can add others }
	 */
	public function choose( $request ) {
		$flow  = $request->get_param( 'flow' );
		$found = $this->found( $flow );
		if ( is_wp_error( $found ) ) {
			return $found;
		}
		$provider = $found['provider'];
		$wanted   = $request->get_param( 'ids' );
		$have     = self::connected( $found['id'] );
		$ids      = array();
		$names    = array();
		$errors   = array();
		foreach ( $found['list'] as $choice ) {
			$chosen = in_array( $choice['id'], $wanted, true );
			// Signing in again also repairs what was connected before.
			if ( ! $chosen && ! in_array( $choice['id'], $have, true ) ) {
				continue;
			}
			if ( $chosen ) {
				$data = $provider->data(
					array(
						'provider' => $found['id'],
						'account'  => $choice['id'],
						'settings' => $choice['settings'],
						'secret'   => $choice['secret'],
					),
					true
				);
				if ( is_wp_error( $data ) ) {
					$errors[] = $choice['name'] . ': ' . $data->get_error_message();
					continue;
				}
			}
			$row = SourceStore::add( $found['id'], $choice['id'], $choice['name'], $choice['settings'], $choice['secret'] );
			if ( $row && $chosen ) {
				$ids[]   = (string) $row;
				$names[] = $choice['name'];
			}
		}
		if ( ! $ids ) {
			return $this->fail( $errors ? implode( ' ', $errors ) : __( 'The platform could not be saved.', 'bizreview' ) );
		}
		if ( $provider instanceof Network ) {
			Networks::schedule();
			Images::soon();
		} else {
			GoogleBusiness::schedule();
		}
		// More Pages can be added without signing in again, until it expires by itself.
		$more = $provider instanceof Network && count( array_diff( array_column( $found['list'], 'id' ), self::connected( $found['id'] ) ) );
		if ( ! $more ) {
			Service::forget( $flow );
		}
		return array(
			'more'   => $more ? $flow : '',
			'ids'    => $ids,
			'names'  => $names,
			'errors' => $errors,
		);
	}

	/**
	 * Find a business by its name with the site's own Google key.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return array|\WP_Error
	 */
	public function search( $request ) {
		$text = trim( (string) $request->get_param( 'q' ) );
		$key  = trim( (string) $request->get_param( 'key' ) );
		$key  = '' !== $key ? $key : (string) bizreview_get_option( 'gookey' );
		if ( '' === $key ) {
			return $this->fail( __( 'Enter your Google API key first.', 'bizreview' ) );
		}
		if ( mb_strlen( $text ) < 2 ) {
			return $this->fail( __( 'Enter the name of your business.', 'bizreview' ) );
		}
		$items = GooglePlaces::search( mb_substr( $text, 0, 200 ), $key );
		return is_wp_error( $items ) ? $this->fail( $items->get_error_message() ) : array( 'items' => $items );
	}
}
