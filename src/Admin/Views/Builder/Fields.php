<?php
/**
 * Fields several shortcodes share.
 *
 * `default` is the shortcode's own default: the builder writes an attribute
 * only when it differs. `always` writes it in any case.
 *
 * @package BizReview
 */

namespace ThemeAtelier\BizReview\Admin\Views\Builder;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Field sets.
 */
class Fields {

	const MODERN = array( 'style', 'any', 'grid,slider,list,masonry,badge' );

	/**
	 * Layout.
	 *
	 * @param array  $styles  Value => label.
	 * @param string $initial Value selected at first.
	 * @return array
	 */
	public static function style( array $styles, $initial ) {
		return array(
			'id'      => 'style',
			'type'    => 'select',
			'title'   => __( 'Layout', 'bizreview' ),
			'options' => $styles,
			'default' => $initial,
			'always'  => true,
		);
	}

	/**
	 * The numbered layouts only.
	 *
	 * @return array
	 */
	public static function classic_styles() {
		return array_filter( bizreview_styles(), 'is_int', ARRAY_FILTER_USE_KEY );
	}

	/**
	 * Number.
	 *
	 * @param string $id      Attribute.
	 * @param string $title   Label.
	 * @param string $initial Default.
	 * @param int    $min     Minimum.
	 * @param int    $max     Maximum, 0 for none.
	 * @param bool   $half    Share the row with the next field.
	 * @return array
	 */
	public static function number( $id, $title, $initial, $min, $max = 0, $half = true ) {
		$field = array(
			'id'      => $id,
			'type'    => 'number',
			'title'   => $title,
			'default' => $initial,
			'min'     => $min,
			'step'    => 1,
		);
		if ( $max ) {
			$field['max'] = $max;
		}
		if ( $half ) {
			$field['row_layout'] = 'half';
		}
		return $field;
	}

	/**
	 * Switch.
	 *
	 * @param string $id      Attribute.
	 * @param string $title   Label.
	 * @param string $on      Value when on.
	 * @param string $off     Value when off.
	 * @param string $initial Default.
	 * @return array
	 */
	public static function toggle( $id, $title, $on, $off, $initial ) {
		return array(
			'id'        => $id,
			'type'      => 'switcher',
			'title'     => $title,
			'on_value'  => $on,
			'off_value' => $off,
			'default'   => $initial,
		);
	}

	/**
	 * Colour.
	 *
	 * @param string $id      Attribute.
	 * @param string $title   Label.
	 * @param string $initial Default.
	 * @return array
	 */
	public static function color( $id, $title, $initial ) {
		return array(
			'id'      => $id,
			'type'    => 'color',
			'title'   => $title,
			'default' => $initial,
		);
	}

	/**
	 * Card with a title above it.
	 *
	 * @param string $title Title.
	 * @return array
	 */
	public static function heading( $title ) {
		return array(
			'type'  => 'heading',
			'title' => $title,
		);
	}

	/**
	 * Options of the modern layouts.
	 *
	 * @return array
	 */
	public static function modern() {
		$fields = array(
			self::heading( __( 'Modern layout options', 'bizreview' ) ),
			self::number( 'columns', __( 'Columns', 'bizreview' ), '3', 1, 4 ),
			self::number( 'lines', __( 'Lines before “Read more”', 'bizreview' ), '5', 0, 20 ),
			self::toggle( 'write_review', __( '“Write a review” button', 'bizreview' ), 'show', 'hide', 'show' ),
			self::toggle( 'show_date', __( 'Review date', 'bizreview' ), 'show', 'hide', 'show' ),
			self::toggle( 'autoplay', __( 'Autoplay (slider)', 'bizreview' ), 'yes', 'no', 'no' ),
			self::color( 'accent_color', __( 'Accent', 'bizreview' ), '#1a73e8' ),
			self::color( 'card_color', __( 'Card', 'bizreview' ), '#ffffff' ),
			self::color( 'text_color', __( 'Text', 'bizreview' ), '#1f2328' ),
			self::number( 'radius', __( 'Corner radius (px)', 'bizreview' ), '14', 0, 40, false ),
		);
		foreach ( $fields as &$field ) {
			$field['dependency'] = self::MODERN;
		}
		return $fields;
	}

	/**
	 * Spacing and background of the section around the reviews.
	 *
	 * @param string $padding Default padding.
	 * @return array
	 */
	public static function section( $padding = '50' ) {
		return array(
			self::heading( __( 'Section', 'bizreview' ) ),
			self::number( 'padding_top', __( 'Padding top', 'bizreview' ), $padding, 0 ),
			self::number( 'padding_bottom', __( 'Padding bottom', 'bizreview' ), $padding, 0 ),
			self::color( 'bg_color', __( 'Background', 'bizreview' ), '#ffffff' ),
		);
	}
}
