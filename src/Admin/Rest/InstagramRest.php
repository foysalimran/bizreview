<?php
/**
 * REST: the "Instagram Configuration" window. Three ways to connect:
 * Business Basic (sign in with Instagram), Business Advanced (sign in with
 * Facebook, then choose accounts) and Manual Setup (access token).
 *
 * @package BizReview
 */

namespace ThemeAtelier\BizReview\Admin\Rest;

use ThemeAtelier\BizReview\Connect\Service;
use ThemeAtelier\BizReview\Core\SourceStore;
use ThemeAtelier\BizReview\Feeds\Images;
use ThemeAtelier\BizReview\Feeds\Instagram;
use ThemeAtelier\BizReview\Feeds\Networks;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Instagram endpoints.
 */
class InstagramRest extends AbstractRestController {

	const APPS = array(
		'basic'    => 'instagram',
		'advanced' => 'instagram_page',
	);

	/**
	 * Routes.
	 *
	 * @return void
	 */
	public function register_routes() {
		$flow = array(
			'type'     => 'string',
			'required' => true,
			'pattern'  => '^[a-f0-9]{32}$',
		);
		$this->route( '/instagram', 'GET', 'index' );
		$this->route(
			'/instagram/start',
			'POST',
			'start',
			array(
				'type' => array(
					'type'     => 'string',
					'enum'     => array_keys( self::APPS ),
					'required' => true,
				),
				'back' => array(
					'type'     => 'string',
					'pattern'  => '^/(platforms|feeds(/(new|[0-9]+))?)$',
					'required' => true,
				),
			)
		);
		$this->route( '/instagram/finish', 'POST', 'finish', array( 'flow' => $flow ) );
		$this->route(
			'/instagram/pages',
			'POST',
			'pages',
			array(
				'flow' => array(
					'required' => false,
					'default'  => '',
					'pattern'  => '^([a-f0-9]{32})?$',
				) + $flow,
				'ids'  => array(
					'type'     => 'array',
					'items'    => array( 'type' => 'string' ),
					'minItems' => 1,
					'maxItems' => 50,
					'required' => true,
				),
			)
		);
		$this->route( '/instagram/manual', 'POST', 'manual', $this->text_args( array( 'token', 'user' ) ) );
	}

	/**
	 * What the window needs when it opens.
	 *
	 * @return array { host, pages }
	 */
	public function index() {
		return array(
			'host'  => Service::host(),
			'pages' => self::describe( Instagram::remembered() ),
		);
	}

	/**
	 * Begin a sign-in. The browser leaves this page and comes back to it.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return array|\WP_Error { url }
	 */
	public function start( $request ) {
		$app    = self::APPS[ $request->get_param( 'type' ) ];
		$status = Service::status( true );
		if ( empty( $status[ $app ] ) ) {
			return $this->fail(
				sprintf(
					/* translators: 1: address of the sign-in service, 2: Instagram or Facebook. */
					__( '%1$s does not offer the sign-in with %2$s right now. Please try again later, or use Manual Setup.', 'bizreview' ),
					Service::host(),
					'instagram' === $app ? 'Instagram' : 'Facebook'
				),
				503
			);
		}
		$begun = Service::begin( $app, 'feed', (string) $request->get_param( 'back' ) );
		return array( 'url' => $begun['url'] );
	}

	/**
	 * The browser is back. Business Basic is connected at once; Business
	 * Advanced answers with the accounts to choose from.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return array|\WP_Error { ids, names, errors, pages, notice }
	 */
	public function finish( $request ) {
		$flow = (string) $request->get_param( 'flow' );
		$list = $this->signed_in( $flow );
		if ( is_wp_error( $list ) ) {
			return $list;
		}
		if ( 'facebook' !== $list[0]['settings']['way'] ) {
			$done = $this->save( $list );
			if ( ! is_wp_error( $done ) ) {
				Service::forget( $flow );
			}
			return $done;
		}
		$notice = Networks::of( 'instagram' )->notice();
		// Signing in again also repairs what was connected before.
		$have = self::connected();
		$old  = array_values(
			array_filter(
				$list,
				static function ( $choice ) use ( $have ) {
					return in_array( (string) $choice['id'], $have, true );
				}
			)
		);
		$done = $old ? $this->save( $old ) : self::result();
		if ( is_wp_error( $done ) ) {
			$done = array( 'errors' => array( $done->get_error_message() ) ) + self::result();
		}
		if ( $old ) {
			Instagram::remember( $list );
		}
		$done['pages']  = self::describe( $list );
		$done['notice'] = $notice;
		return $done;
	}

	/**
	 * Connect the accounts chosen in the list.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return array|\WP_Error
	 */
	public function pages( $request ) {
		$flow = (string) $request->get_param( 'flow' );
		$list = '' === $flow ? Instagram::remembered() : $this->signed_in( $flow );
		if ( is_wp_error( $list ) ) {
			return $list;
		}
		$ids    = $request->get_param( 'ids' );
		$chosen = array_values(
			array_filter(
				$list,
				static function ( $choice ) use ( $ids ) {
					return in_array( $choice['id'], $ids, true );
				}
			)
		);
		if ( ! $chosen ) {
			return $this->fail( __( 'This list has expired. Please connect your Facebook account again.', 'bizreview' ) );
		}
		$done = $this->save( $chosen );
		if ( ! is_wp_error( $done ) && '' !== $flow ) {
			// Kept from now on, so more can be added without signing in again.
			Instagram::remember( $list );
			Service::forget( $flow );
		}
		return $done;
	}

	/**
	 * Connect with an access token.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return array|\WP_Error
	 */
	public function manual( $request ) {
		$token = trim( (string) $request->get_param( 'token' ) );
		$user  = trim( (string) $request->get_param( 'user' ) );
		if ( '' === $token || ! preg_match( '/^\d+$/', $user ) ) {
			return $this->fail( __( 'Enter the access token and the Instagram user ID. The ID has digits only.', 'bizreview' ) );
		}
		$choice = Networks::of( 'instagram' )->by_token( $token, $user );
		return is_wp_error( $choice ) ? $this->fail( $choice->get_error_message() ) : $this->save( array( $choice ) );
	}

	/**
	 * Accounts of a finished sign-in, with their keys.
	 *
	 * @param string $flow Sign-in.
	 * @return array[]|\WP_Error
	 */
	private function signed_in( $flow ) {
		$done = Service::tokens( $flow );
		if ( ! is_wp_error( $done ) && in_array( $done['app'], self::APPS, true ) ) {
			$list = Networks::of( 'instagram' )->choices( array( 'app' => $done['app'] ) + $done['tokens'] );
			return is_wp_error( $list ) ? $this->fail( $list->get_error_message() ) : $list;
		}
		return $this->fail( is_wp_error( $done ) ? $done->get_error_message() : __( 'This sign-in has expired. Please start again.', 'bizreview' ) );
	}

	/**
	 * Save accounts. Each one is loaded first, and kept only when that worked.
	 *
	 * @param array[] $list Accounts with their keys.
	 * @return array|\WP_Error
	 */
	private function save( array $list ) {
		$network = Networks::of( 'instagram' );
		$done    = self::result();
		foreach ( $list as $choice ) {
			$data = $network->data(
				array(
					'provider' => $network->id(),
					'account'  => $choice['id'],
					'settings' => $choice['settings'],
					'secret'   => $choice['secret'],
				),
				true
			);
			if ( is_wp_error( $data ) ) {
				$done['errors'][] = $choice['name'] . ': ' . $data->get_error_message();
				continue;
			}
			$row = SourceStore::add( $network->id(), $choice['id'], $choice['name'], $choice['settings'], $choice['secret'] );
			if ( $row ) {
				$done['ids'][]   = (string) $row;
				$done['names'][] = $choice['name'];
			}
		}
		if ( ! $done['ids'] ) {
			return $this->fail( $done['errors'] ? implode( ' ', $done['errors'] ) : __( 'The account could not be saved.', 'bizreview' ) );
		}
		Networks::schedule();
		Images::soon();
		return $done;
	}

	/**
	 * An empty answer.
	 *
	 * @return array
	 */
	private static function result() {
		return array(
			'ids'    => array(),
			'names'  => array(),
			'errors' => array(),
			'pages'  => array(),
			'notice' => '',
		);
	}

	/**
	 * User ids of the connected accounts.
	 *
	 * @return string[]
	 */
	private static function connected() {
		$have = array();
		foreach ( SourceStore::feeds() as $source ) {
			if ( Networks::of( 'instagram' )->id() === $source['provider'] ) {
				$have[] = (string) $source['account'];
			}
		}
		return $have;
	}

	/**
	 * The list for the app, without the keys.
	 *
	 * @param array[] $list Accounts.
	 * @return array[]
	 */
	private static function describe( array $list ) {
		$have = self::connected();
		return array_map(
			static function ( $choice ) use ( $have ) {
				return array(
					'id'        => (string) $choice['id'],
					'name'      => $choice['name'],
					'detail'    => $choice['detail'],
					'avatar'    => isset( $choice['avatar'] ) ? esc_url_raw( $choice['avatar'] ) : '',
					'connected' => in_array( (string) $choice['id'], $have, true ),
				);
			},
			$list
		);
	}
}
