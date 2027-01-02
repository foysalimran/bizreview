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
	 * @return array
	 */
	public static function number( $id, $title, $initial, $min, $max = 0 ) {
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
			self::number( 'radius', __( 'Corner radius (px)', 'bizreview' ), '14', 0, 40 ),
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

	/**
	 * Explanations below the titles, by attribute.
	 *
	 * @return array
	 */
	public static function hints() {
		return array(
			'style'          => __( 'How the reviews are arranged. The numbered layouts are the classic ones.', 'bizreview' ),
			'max_rows'       => __( 'At most this many are shown.', 'bizreview' ),
			'min_rating'     => __( 'Reviews with fewer stars are left out.', 'bizreview' ),
			'columns'        => __( 'Reviews next to each other on a computer.', 'bizreview' ),
			'lines'          => __( 'Longer reviews are cut off here. 0 shows the whole text.', 'bizreview' ),
			'write_review'   => __( 'Takes visitors to Google, where they can review you.', 'bizreview' ),
			'show_date'      => __( 'When the review was written.', 'bizreview' ),
			'autoplay'       => __( 'The next review comes by itself.', 'bizreview' ),
			'accent_color'   => __( 'Buttons and links.', 'bizreview' ),
			'card_color'     => __( 'Behind each review.', 'bizreview' ),
			'text_color'     => __( 'Names and texts.', 'bizreview' ),
			'radius'         => __( '0 makes square corners.', 'bizreview' ),
			'padding_top'    => __( 'Empty space above, in pixels.', 'bizreview' ),
			'padding_bottom' => __( 'Empty space below, in pixels.', 'bizreview' ),
			'margin_top'     => __( 'Distance to what is above, in pixels.', 'bizreview' ),
			'margin_bottom'  => __( 'Distance to what is below, in pixels.', 'bizreview' ),
			'bg_color'       => __( 'Behind the whole section.', 'bizreview' ),
			'place_id'       => __( 'Shows another business. Empty uses the one from the settings.', 'bizreview' ),
			'sort'           => __( 'Choose which reviews come first.', 'bizreview' ),
			'order'          => __( 'The order when “Most relevant” is chosen.', 'bizreview' ),
			'place_info'     => __( 'Name, average rating and number of reviews above the reviews.', 'bizreview' ),
			'hide_empty'     => __( 'Leave out reviews that have only stars.', 'bizreview' ),
			'cat'            => __( 'Show only the reviews of one category.', 'bizreview' ),
			'pagination'     => __( 'Visitors turn the pages to see more reviews.', 'bizreview' ),
			'id'             => __( 'The badge to show.', 'bizreview' ),
		);
	}
}
