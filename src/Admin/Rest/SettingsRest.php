<?php
/**
 * REST: read and save the settings.
 *
 * GET  /settings            { schema, values }
 * POST /settings { values } the same after saving; 422 { errors, message }
 *                           when a value is refused.
 *
 * @package BizReview
 */

namespace ThemeAtelier\BizReview\Admin\Rest;

use ThemeAtelier\BizReview\Admin\Schema\SchemaRegistry;
use ThemeAtelier\BizReview\Admin\Views\BizReviewSettings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Settings endpoint.
 */
class SettingsRest extends AbstractRestController {

	const OPTION = 'bizreview_options';

	/**
	 * Routes.
	 *
	 * @return void
	 */
	public function register_routes() {
		$this->route( '/settings', 'GET', 'get' );
		$this->route(
			'/settings',
			'POST',
			'save',
			array(
				'values' => array(
					'type'     => 'object',
					'required' => true,
				),
			)
		);
	}

	/**
	 * Sections and stored values.
	 *
	 * @return array
	 */
	public static function payload() {
		BizReviewSettings::register( self::OPTION );
		$stored = bizreview_get_options();
		$values = array();
		foreach ( SchemaRegistry::stored_fields( self::OPTION ) as $id => $field ) {
			$default = isset( $field['default'] ) ? $field['default'] : '';
			$value   = isset( $stored[ $id ] ) && is_scalar( $stored[ $id ] ) ? (string) $stored[ $id ] : (string) $default;
			// An empty number and an unknown choice have always meant the default.
			if ( ( '' === $value && 'number' === $field['type'] ) || ( 'select' === $field['type'] && ! isset( $field['options'][ $value ] ) ) ) {
				$value = (string) $default;
			}
			$values[ $id ] = $value;
		}
		return array(
			'schema' => SchemaRegistry::client_sections( self::OPTION ),
			'values' => (object) $values,
		);
	}

	/**
	 * GET.
	 *
	 * @return \WP_REST_Response
	 */
	public function get() {
		return rest_ensure_response( self::payload() );
	}

	/**
	 * POST: merge the given values into the stored settings. Keys that are
	 * not in this plugin's sections are never written or removed.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 */
	public function save( $request ) {
		BizReviewSettings::register( self::OPTION );
		$fields = SchemaRegistry::stored_fields( self::OPTION );
		$input  = array_intersect_key( (array) $request->get_param( 'values' ), $fields );
		$errors = array();
		$clean  = array();

		foreach ( $input as $id => $value ) {
			$clean[ $id ] = SchemaRegistry::sanitize( $fields[ $id ], $value );
			if ( '' !== $clean[ $id ] && ! empty( $fields[ $id ]['pattern'] ) && ! preg_match( $fields[ $id ]['pattern'], $clean[ $id ] ) ) {
				$errors[ $id ] = $fields[ $id ]['pattern_message'];
			}
		}
		if ( $errors ) {
			return new \WP_REST_Response(
				array(
					'errors'  => $errors,
					'message' => reset( $errors ),
				),
				422
			);
		}

		$stored = get_option( self::OPTION, array() );
		$stored = array_merge( is_array( $stored ) ? $stored : array(), $clean );
		// A switch that is off has never been stored.
		foreach ( $clean as $id => $value ) {
			if ( 'switcher' === $fields[ $id ]['type'] && '' === $value ) {
				unset( $stored[ $id ] );
			}
		}
		// register_setting() runs on admin_init, which REST requests never reach.
		update_option( self::OPTION, bizreview_sanitize_options( $stored ) );

		return rest_ensure_response( self::payload() );
	}
}
