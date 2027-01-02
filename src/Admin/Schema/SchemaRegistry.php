<?php
/**
 * The field configs of the settings (src/Admin/Views/Settings).
 *
 * Every id is the key the value has always had in "bizreview_options", so
 * settings saved by earlier versions are read and written unchanged.
 *
 * @package BizReview
 */

namespace ThemeAtelier\BizReview\Admin\Schema;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Section store and field helpers.
 */
class SchemaRegistry {

	/**
	 * Registered sections by option name.
	 *
	 * @var array
	 */
	private static $sections = array();

	/**
	 * Add a section.
	 *
	 * @param string $unique  Option name.
	 * @param array  $section id, title, icon, fields, and for a locked section
	 *                        pro_only and description.
	 * @return void
	 */
	public static function create_section( $unique, array $section ) {
		self::$sections[ $unique ][ $section['id'] ] = $section;
	}

	/**
	 * Registered sections.
	 *
	 * @param string $unique Option name.
	 * @return array
	 */
	public static function sections_for( $unique ) {
		return isset( self::$sections[ $unique ] ) ? array_values( self::$sections[ $unique ] ) : array();
	}

	/**
	 * Sections as the app reads them.
	 *
	 * @param string $unique Option name.
	 * @return array
	 */
	public static function client_sections( $unique ) {
		return array_map(
			static function ( $section ) {
				$section['fields'] = self::client_fields( $section['fields'] );
				return $section;
			},
			self::sections_for( $unique )
		);
	}

	/**
	 * Fields as the app reads them: options become a list, because a JSON
	 * object would not keep the order of numeric keys.
	 *
	 * @param array $fields Field configs.
	 * @return array
	 */
	public static function client_fields( array $fields ) {
		foreach ( $fields as &$field ) {
			if ( ! isset( $field['options'] ) ) {
				continue;
			}
			$options = array();
			foreach ( $field['options'] as $value => $label ) {
				// More about an option: icon, pro_only.
				$more      = is_array( $label ) ? $label : array( 'label' => $label );
				$options[] = array(
					'value' => (string) $value,
					'label' => html_entity_decode( (string) $more['label'], ENT_QUOTES, 'UTF-8' ),
				) + $more;
			}
			$field['options'] = $options;
		}
		return $fields;
	}

	/**
	 * The fields with a stored value, by id. Fields of locked sections are
	 * left out: they are only shown.
	 *
	 * @param string $unique Option name.
	 * @return array
	 */
	public static function stored_fields( $unique ) {
		$fields = array();
		foreach ( self::sections_for( $unique ) as $section ) {
			if ( empty( $section['pro_only'] ) ) {
				$fields += self::by_id( $section['fields'] );
			}
		}
		return $fields;
	}

	/**
	 * Fields that have an id, by id.
	 *
	 * @param array $fields Field configs.
	 * @return array
	 */
	public static function by_id( array $fields ) {
		return array_column(
			array_filter(
				$fields,
				static function ( $field ) {
					return isset( $field['id'] ) && empty( $field['pro_only'] );
				}
			),
			null,
			'id'
		);
	}

	/**
	 * Add the explanation that is shown below the title.
	 *
	 * @param array $fields Field configs.
	 * @param array $texts  Explanations by field id.
	 * @return array
	 */
	public static function explain( array $fields, array $texts ) {
		foreach ( $fields as &$field ) {
			if ( isset( $field['id'], $texts[ $field['id'] ] ) ) {
				$field['subtitle'] = $texts[ $field['id'] ];
			}
		}
		return $fields;
	}

	/**
	 * Clean one submitted value according to its field.
	 *
	 * @param array $field Field config.
	 * @param mixed $value Submitted value.
	 * @return string
	 */
	public static function sanitize( array $field, $value ) {
		$value   = is_scalar( $value ) ? (string) $value : '';
		$default = isset( $field['default'] ) ? (string) $field['default'] : '';

		switch ( $field['type'] ) {
			case 'number':
				if ( ! is_numeric( $value ) ) {
					return $default;
				}
				$number = (int) $value;
				$number = isset( $field['min'] ) ? max( (int) $field['min'], $number ) : $number;
				$number = isset( $field['max'] ) ? min( (int) $field['max'], $number ) : $number;
				return (string) $number;
			case 'column':
				$number = (int) $value;
				return $number < 1 ? $default : (string) min( (int) $field['max'], $number );
			case 'select':
			case 'button_set':
				return isset( $field['options'][ $value ] ) && empty( $field['options'][ $value ]['pro_only'] ) ? $value : $default;
			case 'switcher':
				$on = isset( $field['on_value'] ) ? $field['on_value'] : '1';
				return ( $value === $on || ( '1' === $on && true === filter_var( $value, FILTER_VALIDATE_BOOLEAN ) ) )
					? $on
					: ( isset( $field['off_value'] ) ? $field['off_value'] : '' );
			case 'textarea':
				return wp_kses_post( $value );
			case 'url':
				return esc_url_raw( trim( $value ) );
			default:
				return trim( sanitize_text_field( $value ) );
		}
	}
}
