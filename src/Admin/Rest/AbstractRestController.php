<?php
/**
 * Base class of the REST endpoints the admin app uses.
 *
 * @package BizReview
 */

namespace ThemeAtelier\BizReview\Admin\Rest;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Namespace, permission and route helper.
 */
abstract class AbstractRestController {

	const NS  = 'bizreview/v1';
	const CAP = 'manage_options';

	/**
	 * Hook in.
	 */
	public function __construct() {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	/**
	 * Register this controller's routes.
	 *
	 * @return void
	 */
	abstract public function register_routes();

	/**
	 * Permission of every route. WordPress checks the REST nonce first.
	 *
	 * @return bool
	 */
	public function can_manage() {
		return current_user_can( self::CAP );
	}

	/**
	 * Register one route.
	 *
	 * @param string $route    Path.
	 * @param string $methods  HTTP method.
	 * @param string $callback Method name.
	 * @param array  $args     Parameters.
	 * @return void
	 */
	protected function route( $route, $methods, $callback, array $args = array() ) {
		register_rest_route(
			self::NS,
			$route,
			array(
				'methods'             => $methods,
				'callback'            => array( $this, $callback ),
				'permission_callback' => array( $this, 'can_manage' ),
				'args'                => $args,
			)
		);
	}

	/**
	 * Parameters that hold one line of text.
	 *
	 * @param string[] $names Names.
	 * @return array
	 */
	protected function text_args( array $names ) {
		return array_fill_keys(
			$names,
			array(
				'type'              => 'string',
				'sanitize_callback' => 'sanitize_text_field',
			)
		);
	}

	/**
	 * An error with a message for the user.
	 *
	 * @param string $message Message.
	 * @param int    $status  HTTP status.
	 * @return \WP_Error
	 */
	protected function fail( $message, $status = 400 ) {
		return new \WP_Error( 'bizreview_error', $message, array( 'status' => $status ) );
	}
}
