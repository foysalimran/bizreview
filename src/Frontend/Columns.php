<?php
/**
 * Numbers by screen: one option with a number for each of five screen sizes,
 * such as the columns of widgets and feeds. A screen without a number of its own follows the
 * next larger one, up to what looks good on it.
 *
 * The same rule is in bizreview-admin/src/lib/screens.js.
 *
 * @package BizReview
 */

namespace ThemeAtelier\BizReview\Frontend;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Columns.
 */
class Columns {

	/**
	 * Ends of the ids, from the largest screen to the smallest.
	 */
	const SCREENS = array( '', '_desktop', '_tablet', '_landscape', '_phone' );

	const INITIAL = 3;
	const MAX     = 6;

	/**
	 * The columns option.
	 *
	 * @param int[] $auto       Most columns on the four smaller screens when no number is set.
	 * @param array $dependency When to show it.
	 * @return array[]
	 */
	public static function fields( array $auto, array $dependency ) {
		return self::screens( 'columns', self::INITIAL, $auto, self::MAX, __( 'Column(s)', 'bizreview' ), __( 'Set number of column(s) in different devices for responsive view.', 'bizreview' ), $dependency );
	}

	/**
	 * Ids of an option.
	 *
	 * @param string $id Id of the largest screen.
	 * @return string[]
	 */
	public static function ids( $id = 'columns' ) {
		return array_map(
			static function ( $end ) use ( $id ) {
				return $id . $end;
			},
			self::SCREENS
		);
	}

	/**
	 * A number for each screen. Only the first field is shown, with a box for
	 * each screen.
	 *
	 * @param string $id         Id.
	 * @param int    $initial    Number of the largest screen.
	 * @param int[]  $auto       See fields().
	 * @param int    $max        Largest number.
	 * @param string $title      Title.
	 * @param string $desc       Text below the boxes.
	 * @param array  $dependency When to show it; empty for always.
	 * @return array[]
	 */
	public static function screens( $id, $initial, array $auto, $max, $title, $desc, array $dependency ) {
		$fields = array();
		foreach ( self::ids( $id ) as $i => $name ) {
			$fields[] = array(
				'id'      => $name,
				'type'    => 'column',
				'default' => 0 === $i ? (string) $initial : '',
				'min'     => 1,
				'max'     => $max,
			) + ( 0 === $i ? array() : array( 'custom' => true ) );
		}
		$fields[0] += array(
			'title'    => $title,
			'subtitle' => implode(
				"\n",
				array(
					__( 'Large Desktop - width > 1200px', 'bizreview' ),
					__( 'Desktop - width > 992px', 'bizreview' ),
					__( 'Tablet - width > 768px', 'bizreview' ),
					__( 'Mobile Landscape - width > 576px', 'bizreview' ),
					__( 'Mobile - width <= 576px', 'bizreview' ),
				)
			),
			'desc'     => $desc,
			'auto'     => $auto,
			'ids'      => self::ids( $id ),
		);
		$fields[0]  = WidgetSettings::with( $fields[0], $dependency );
		return $fields;
	}

	/**
	 * The number for each screen.
	 *
	 * @param array  $s       Settings.
	 * @param int[]  $auto    See fields().
	 * @param string $id      Id.
	 * @param int    $initial Number of the largest screen when none is set.
	 * @return int[] Five numbers, the largest screen first.
	 */
	public static function of( array $s, array $auto, $id = 'columns', $initial = self::INITIAL ) {
		$numbers = array();
		$last    = $initial;
		foreach ( self::ids( $id ) as $i => $name ) {
			$own = isset( $s[ $name ] ) ? (int) $s[ $name ] : 0;
			if ( $own < 1 ) {
				$own = 0 === $i ? $initial : min( $last, $auto[ $i - 1 ] );
			}
			$last      = min( self::MAX, $own );
			$numbers[] = $last;
		}
		return $numbers;
	}

	/**
	 * CSS custom properties.
	 *
	 * @param int[]  $numbers What of() returned.
	 * @param string $prefix  Start of the names.
	 * @return array
	 */
	public static function css( array $numbers, $prefix ) {
		$css = array();
		foreach ( $numbers as $i => $number ) {
			$css[ $prefix . ( $i + 1 ) ] = (string) $number;
		}
		return $css;
	}
}
