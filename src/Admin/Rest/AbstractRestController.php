<?php
/**
 * Base class of the REST endpoints the admin app uses.
 *
 * @package BizReview
 */

namespace ThemeAtelier\BizReview\Admin\Rest;

use ThemeAtelier\BizReview\Sources\Provider;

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

	/**
	 * Form fields for the app.
	 *
	 * @param Provider   $provider Provider.
	 * @param array|null $fields   Fields, when it has several forms.
	 * @return array[]
	 */
	protected function provider_fields( Provider $provider, $fields = null ) {
		return array_map(
			static function ( $field ) use ( $provider ) {
				if ( ! empty( $field['secret'] ) && '' !== $provider->saved_secret() ) {
					$field['optional'] = true;
					$field['saved']    = true;
				}
				if ( isset( $field['options'] ) ) {
					$names            = empty( $field['named'] ) ? array_keys( $field['options'] ) : array_values( $field['options'] );
					$field['options'] = array_map( 'strval', array_keys( $field['options'] ) );
					$field['names']   = array_map( 'strval', $names );
				}
				return $field;
			},
			null === $fields ? $provider->fields() : $fields
		);
	}

	/**
	 * Clean the values of a connect form.
	 *
	 * @param Provider   $provider Provider.
	 * @param array      $input    Submitted values.
	 * @param array|null $fields   Fields, when it has several forms.
	 * @return array|\WP_Error { values, secret }
	 */
	protected function provider_values( Provider $provider, array $input, $fields = null ) {
		$values = array();
		$secret = '';
		foreach ( null === $fields ? $provider->fields() : $fields as $field ) {
			$id    = $field['id'];
			$value = isset( $input[ $id ] ) && is_scalar( $input[ $id ] ) ? trim( sanitize_text_field( (string) $input[ $id ] ) ) : '';
			if ( ! empty( $field['secret'] ) ) {
				$value  = '' !== $value ? $value : $provider->saved_secret();
				$secret = $value;
			} else {
				$values[ $id ] = $value;
			}
			if ( '' === $value && empty( $field['optional'] ) ) {
				/* translators: %s: name of a form field. */
				return $this->fail( sprintf( __( 'Fill in “%s”.', 'bizreview' ), $field['label'] ) );
			}
		}
		return array(
			'values' => $values,
			'secret' => $secret,
		);
	}

	/**
	 * Make a draft page with one block.
	 *
	 * @param string $title Title.
	 * @param string $block Block name.
	 * @param int    $id    What the block shows.
	 * @return array|\WP_Error { edit, view }
	 */
	protected function draft_page( $title, $block, $id ) {
		if ( ! current_user_can( 'edit_pages' ) ) {
			return $this->fail( __( 'You are not allowed to create pages.', 'bizreview' ), 403 );
		}
		$page = wp_insert_post(
			array(
				'post_type'    => 'page',
				'post_status'  => 'draft',
				'post_title'   => wp_slash( $title ),
				'post_content' => '<!-- wp:' . $block . ' {"id":' . (int) $id . '} /-->',
			),
			true
		);
		return is_wp_error( $page ) ? $this->fail( $page->get_error_message() ) : array(
			'edit' => get_edit_post_link( $page, 'raw' ),
			'view' => get_preview_post_link( $page ),
		);
	}
}
