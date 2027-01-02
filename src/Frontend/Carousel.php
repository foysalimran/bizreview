<?php
/**
 * The carousel of widgets, feeds and shortcodes: its options, its markup and
 * its files. It runs on Swiper, with the options of Eventful.
 *
 * @package BizReview
 */

namespace ThemeAtelier\BizReview\Frontend;

use ThemeAtelier\BizReview\Admin\Schema\SchemaRegistry;
use ThemeAtelier\BizReview\Edition\Edition;
use ThemeAtelier\BizReview\Frontend\WidgetSettings as W;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Carousel.
 */
class Carousel {

	const HANDLE = 'bizreview-carousel';

	/**
	 * Arrows, pointing right: path, width of the line, filled.
	 */
	const ICONS = array(
		'rounded'    => array( 'M9 18l6-6-6-6', '2', false ),
		'double'     => array( 'M6 17l5-5-5-5M13 17l5-5-5-5', '2', false ),
		'bubble'     => array( 'M12 2a10 10 0 1 0 0 20 10 10 0 1 0 0-20M10.5 8l4 4-4 4', '1.8', false ),
		'long-arrow' => array( 'M3 12h18M15 6l6 6-6 6', '2', false ),
		'arrow'      => array( 'M4 9h8V4l8 8-8 8v-5H4z', '1.6', false ),
		'caret'      => array( 'M8 5l9 7-9 7z', '1', true ),
		'thin'       => array( 'M9 20l6-8-6-8', '1.2', false ),
	);

	/**
	 * The options. `group` is the tab inside the "Carousel" tab.
	 *
	 * @param bool   $pictures Whether the slides are pictures that take time to load.
	 * @param string $several  Layouts that show several slides at once, or "" for all.
	 * @return array[]
	 */
	public static function fields( $pictures, $several = '' ) {
		$pro   = ! Edition::PRO;
		$many  = '' === $several ? array() : array( 'layout', '==', $several );
		$plays = array( 'autoplay', '==', '1' );
		$nav   = array( 'nav', '!=', 'hide' );
		$dots  = array( 'dots', '!=', 'hide' );
		$shown = array(
			'show'           => __( 'Show', 'bizreview' ),
			'hide'           => __( 'Hide', 'bizreview' ),
			'hide_on_mobile' => __( 'Hide on Mobile', 'bizreview' ),
		);
		$ones  = array( 1, 1, 1, 1 );

		$groups = array(
			'control'    => array_merge(
				array(
					self::choice(
						'slide_style',
						__( 'Carousel Style', 'bizreview' ),
						'standard',
						array(
							'standard'  => __( 'Standard', 'bizreview' ),
							'center'    => self::option( __( 'Center', 'bizreview' ), $pro ),
							'multi_row' => self::option( __( 'Multi Row', 'bizreview' ), $pro ),
						),
						$many
					),
				),
				$pro ? array() : Columns::screens( 'slide_rows', 2, array( 2, 2, 1, 1 ), 4, __( 'Row(s)', 'bizreview' ), __( 'Set number of row(s) in different devices for responsive view.', 'bizreview' ), self::both( $many, array( 'slide_style', '==', 'multi_row' ) ) ),
				Columns::screens( 'slide_scroll', 1, $ones, Columns::MAX, __( 'Slides To Scroll', 'bizreview' ), $pictures ? __( 'Number of post(s) to scroll at a time.', 'bizreview' ) : __( 'Number of review(s) to scroll at a time.', 'bizreview' ), $many ),
				array(
					W::heading( __( 'Playback', 'bizreview' ) ),
					W::toggle( 'autoplay', __( 'AutoPlay', 'bizreview' ), '1' ),
					array( 'unit' => 'ms' ) + self::steps( W::number( 'autoplay_delay', __( 'AutoPlay Speed', 'bizreview' ), '2000', 0, 10000, $plays ) ),
					array( 'unit' => 'ms' ) + self::steps( W::number( 'slide_speed', __( 'Carousel Speed', 'bizreview' ), '600', 0, 20000 ) ),
					W::toggle( 'pause_hover', __( 'Pause on Hover', 'bizreview' ), '1', $plays ),
					W::toggle( 'slide_loop', __( 'Infinite Loop', 'bizreview' ), '1' ),
					W::heading( __( 'Loading', 'bizreview' ) ),
					W::toggle( 'slide_lazy', __( 'Lazy Load', 'bizreview' ), '1' ),
				),
				$pictures ? array( W::with( W::color( 'slide_spinner', __( 'Preloader Color', 'bizreview' ) ), array( 'slide_lazy', '==', '1' ) ) ) : array(),
				array(
					W::heading( __( 'Movement', 'bizreview' ) ),
					self::choice(
						'slide_dir',
						__( 'Carousel Direction', 'bizreview' ),
						'ltr',
						array(
							'ltr' => __( 'Right to Left', 'bizreview' ),
							'rtl' => __( 'Left to Right', 'bizreview' ),
						)
					),
					self::choice(
						'slide_effect',
						__( 'Transition Effect', 'bizreview' ),
						'slide',
						array(
							'slide'     => __( 'Slide', 'bizreview' ),
							'fade'      => self::option( __( 'Fade', 'bizreview' ), $pro ),
							'coverflow' => self::option( __( 'Coverflow', 'bizreview' ), $pro ),
							'cube'      => self::option( __( 'Cube', 'bizreview' ), $pro ),
							'flip'      => self::option( __( 'Flip', 'bizreview' ), $pro ),
						),
						array( 'slide_style', '==', 'standard' ),
						'select'
					),
				)
			),
			'navigation' => array(
				self::choice( 'nav', __( 'Navigation', 'bizreview' ), 'show', $shown ),
				self::choice(
					'nav_position',
					__( 'Select Position', 'bizreview' ),
					'top_right',
					array(
						'top_right'                   => __( 'Top right', 'bizreview' ),
						'top_center'                  => __( 'Top center', 'bizreview' ),
						'top_left'                    => __( 'Top left', 'bizreview' ),
						'bottom_left'                 => self::option( __( 'Bottom left', 'bizreview' ), $pro ),
						'bottom_center'               => self::option( __( 'Bottom center', 'bizreview' ), $pro ),
						'bottom_right'                => self::option( __( 'Bottom right', 'bizreview' ), $pro ),
						'vertically_center_outer'     => self::option( __( 'Vertically center outer', 'bizreview' ), $pro ),
						'vertical_center_inner'       => self::option( __( 'Vertically center inner', 'bizreview' ), $pro ),
						'vertical_center_inner_hover' => self::option( __( 'Vertically center inner on hover', 'bizreview' ), $pro ),
					),
					$nav,
					'select'
				),
				self::choice( 'nav_icon', __( 'Choose an Icon', 'bizreview' ), 'rounded', self::icons( $pro ), $nav ),
				array( 'unit' => 'px' ) + W::number( 'nav_size', __( 'Arrow Icon Size', 'bizreview' ), '18', 8, 100, $nav ),
				array( 'unit' => 'px' ) + W::number( 'nav_radius', __( 'Navigation Border Radius', 'bizreview' ), '0', 0, 100, $nav ),
				W::heading( __( 'Navigation Color', 'bizreview' ), $nav ),
				W::with( W::color( 'nav_color', __( 'Color', 'bizreview' ) ), $nav ),
				W::with( W::color( 'nav_hover_color', __( 'Hover Color', 'bizreview' ) ), $nav ),
				W::with( W::color( 'nav_bg', __( 'Background', 'bizreview' ) ), $nav ),
				W::with( W::color( 'nav_hover_bg', __( 'Hover Background', 'bizreview' ) ), $nav ),
				W::with( W::color( 'nav_border', __( 'Border', 'bizreview' ) ), $nav ),
				W::with( W::color( 'nav_hover_border', __( 'Hover Border', 'bizreview' ) ), $nav ),
			),
			'pagination' => array_merge(
				array(
					self::choice( 'dots', __( 'Pagination', 'bizreview' ), 'show', $shown ),
					self::choice(
						'dots_type',
						__( 'Pagination Type', 'bizreview' ),
						'dots',
						array(
							'dots'   => __( 'Dots', 'bizreview' ),
							'number' => self::option( __( 'Number', 'bizreview' ), $pro ),
						),
						$dots
					),
					W::toggle( 'dots_dynamic', __( 'Dynamic Pagination', 'bizreview' ), '', $dots ),
					W::heading( __( 'Pagination Color', 'bizreview' ), $dots ),
					W::with( W::color( 'dots_color', __( 'Color', 'bizreview' ) ), $dots ),
					W::with( W::color( 'dots_active', __( 'Active Color', 'bizreview' ) ), $dots ),
				),
				$pro ? array() : array(
					W::with( W::color( 'dots_text', __( 'Number', 'bizreview' ) ), array( 'dots|dots_type', '!=|==', 'hide|number' ) ),
					W::with( W::color( 'dots_text_active', __( 'Active Number', 'bizreview' ) ), array( 'dots|dots_type', '!=|==', 'hide|number' ) ),
				)
			),
			'misc'       => array(
				W::toggle( 'slide_height', __( 'Adaptive Carousel Height', 'bizreview' ), '', array( 'slide_style|slide_effect', '!=|not-any', 'multi_row|cube,flip' ) ),
				W::toggle( 'slide_keys', __( 'Tab and Key Navigation', 'bizreview' ), '1' ),
				W::toggle( 'slide_touch', __( 'Touch Swipe', 'bizreview' ), '1' ),
				W::toggle( 'slide_drag', __( 'Mouse Draggable', 'bizreview' ), '1' ),
				W::toggle( 'slide_wheel', __( 'Mouse Wheel', 'bizreview' ), '' ),
			),
		);

		$fields = array();
		foreach ( $groups as $group => $list ) {
			foreach ( $list as $field ) {
				$fields[] = array( 'group' => $group ) + $field;
			}
		}
		return SchemaRegistry::explain( $fields, self::hints( $pictures ) );
	}

	/**
	 * Explanations below the titles, by field id.
	 *
	 * @param bool $pictures See fields().
	 * @return array
	 */
	private static function hints( $pictures ) {
		return array(
			'slide_style'      => __( 'Choose how the slides are arranged.', 'bizreview' ),
			'autoplay'         => __( 'Enable or disable automatic slide rotation.', 'bizreview' ),
			'autoplay_delay'   => __( 'Control the delay time between slides during autoplay.', 'bizreview' ),
			'slide_speed'      => __( 'Adjust the transition animation speed between slides.', 'bizreview' ),
			'pause_hover'      => __( 'Stop the carousel while the pointer is over it, so a visitor can read without it moving on.', 'bizreview' ),
			'slide_loop'       => $pictures ? __( 'Run the carousel continuously, rejoining the first post after the last.', 'bizreview' ) : __( 'Run the carousel continuously, rejoining the first review after the last.', 'bizreview' ),
			'slide_lazy'       => $pictures ? __( 'Load each picture only as it comes into view, which makes the page faster.', 'bizreview' ) : __( 'Load the pictures of the reviewers only as they come into view, which makes the page faster.', 'bizreview' ),
			'slide_spinner'    => __( 'Shown while a picture is loading.', 'bizreview' ),
			'slide_dir'        => __( 'Choose the sliding direction of the carousel.', 'bizreview' ),
			'slide_effect'     => __( 'Select how slides transition between each other (e.g., fade, cube, or flip).', 'bizreview' ),
			'nav'              => __( 'Show or hide the carousel navigation arrows.', 'bizreview' ),
			'nav_position'     => __( 'Choose where the navigation arrows appear in the carousel.', 'bizreview' ),
			'nav_icon'         => __( 'Select an icon style for the navigation arrows.', 'bizreview' ),
			'nav_size'         => __( 'Set the size of the navigation arrow icons.', 'bizreview' ),
			'nav_radius'       => __( 'Control the border radius of navigation arrow backgrounds.', 'bizreview' ),
			'nav_color'        => __( 'Arrow icon.', 'bizreview' ),
			'nav_hover_color'  => __( 'Icon under the pointer.', 'bizreview' ),
			'nav_bg'           => __( 'Behind the icon.', 'bizreview' ),
			'nav_hover_bg'     => __( 'Behind it under the pointer.', 'bizreview' ),
			'nav_border'       => __( 'Around the arrow.', 'bizreview' ),
			'nav_hover_border' => __( 'Around it under the pointer.', 'bizreview' ),
			'dots'             => __( 'Show or hide the carousel pagination indicators.', 'bizreview' ),
			'dots_type'        => __( 'Choose the style of pagination to display.', 'bizreview' ),
			'dots_dynamic'     => __( 'Shows only a few dots at a time, for better navigation with many slides.', 'bizreview' ),
			'dots_color'       => __( 'The other slides.', 'bizreview' ),
			'dots_active'      => __( 'The slide in view.', 'bizreview' ),
			'dots_text'        => __( 'Digits of the other slides.', 'bizreview' ),
			'dots_text_active' => __( 'Digits of the slide in view.', 'bizreview' ),
			'slide_height'     => __( 'Dynamically adjust the carousel height based on each slide’s content height.', 'bizreview' ),
			'slide_keys'       => __( 'Enable keyboard navigation using tab and arrow keys for carousel accessibility.', 'bizreview' ),
			'slide_touch'      => __( 'Allow users to navigate the carousel using touch gestures on mobile devices.', 'bizreview' ),
			'slide_drag'       => __( 'Enable dragging slides using the mouse on desktop devices.', 'bizreview' ),
			'slide_wheel'      => __( 'Navigate carousel slides using the mouse wheel.', 'bizreview' ),
		);
	}

	/**
	 * Choice between a few values.
	 *
	 * @param string     $id         Id.
	 * @param string     $title      Label.
	 * @param string     $initial    Default.
	 * @param array      $options    Labels by value.
	 * @param array|null $dependency When to show it.
	 * @param string     $type       button_set|select.
	 * @return array
	 */
	private static function choice( $id, $title, $initial, array $options, $dependency = null, $type = 'button_set' ) {
		return W::with(
			array(
				'id'      => $id,
				'type'    => $type,
				'title'   => $title,
				'default' => $initial,
				'options' => $options,
			),
			$dependency
		);
	}

	/**
	 * An option only Pro has is shown, but cannot be chosen.
	 *
	 * @param string $label  Label.
	 * @param bool   $locked Whether it is locked.
	 * @return array|string
	 */
	private static function option( $label, $locked ) {
		return $locked ? array(
			'label'    => $label,
			'pro_only' => true,
		) : $label;
	}

	/**
	 * Arrows to choose from.
	 *
	 * @param bool $locked Whether all but the first are locked.
	 * @return array
	 */
	private static function icons( $locked ) {
		$labels  = array(
			'rounded'    => __( 'Rounded', 'bizreview' ),
			'double'     => __( 'Double', 'bizreview' ),
			'bubble'     => __( 'Circle', 'bizreview' ),
			'long-arrow' => __( 'Long arrow', 'bizreview' ),
			'arrow'      => __( 'Wide arrow', 'bizreview' ),
			'caret'      => __( 'Triangle', 'bizreview' ),
			'thin'       => __( 'Thin', 'bizreview' ),
		);
		$options = array();
		foreach ( $labels as $id => $label ) {
			$options[ $id ] = array(
				'label' => $label,
				'icon'  => self::ICONS[ $id ],
			) + ( $locked && 'rounded' !== $id ? array( 'pro_only' => true ) : array() );
		}
		return $options;
	}

	/**
	 * Milliseconds go in steps of 100.
	 *
	 * @param array $field Number.
	 * @return array
	 */
	private static function steps( array $field ) {
		$field['step'] = 100;
		return $field;
	}

	/**
	 * Two conditions.
	 *
	 * @param array $a Condition, or empty.
	 * @param array $b Condition.
	 * @return array
	 */
	private static function both( array $a, array $b ) {
		return $a ? array( "$a[0]|$b[0]", "$a[1]|$b[1]", "$a[2]|$b[2]" ) : $b;
	}

	/**
	 * Register the files (once).
	 *
	 * @return void
	 */
	public static function register() {
		if ( ! wp_style_is( self::HANDLE, 'registered' ) ) {
			wp_register_style( 'bizreview-swiper', BIZREVIEW_DIR_URL . 'assets/css/swiper-bundle.min.css', array(), '11.2.10' );
			wp_register_style( self::HANDLE, BIZREVIEW_DIR_URL . 'assets/css/carousel.css', array( 'bizreview-swiper' ), BIZREVIEW_VERSION );
			wp_register_script( 'bizreview-swiper', BIZREVIEW_DIR_URL . 'assets/js/swiper-bundle.min.js', array(), '11.2.10', true );
			wp_register_script( self::HANDLE, BIZREVIEW_DIR_URL . 'assets/js/carousel.js', array( 'bizreview-swiper' ), BIZREVIEW_VERSION, true );
		}
	}

	/**
	 * Enqueue the files.
	 *
	 * @return void
	 */
	public static function assets() {
		self::register();
		wp_enqueue_style( self::HANDLE );
		Edition::carousel_assets();
		wp_enqueue_script( self::HANDLE );
	}

	/**
	 * Print a carousel.
	 *
	 * @param array    $s       Settings.
	 * @param int[]    $columns Slides next to each other on each screen.
	 * @param array    $items   One entry for each slide.
	 * @param callable $item    Prints one of them.
	 * @param string   $label   Name for screen readers.
	 * @param bool     $small   Slides that stay readable when they are small: pictures.
	 * @return void
	 */
	public static function render( array $s, array $columns, array $items, callable $item, $label, $small = false ) {
		self::open( $s, $columns, $label, $small );
		$text = is_rtl() ? 'rtl' : 'ltr';
		foreach ( $items as $entry ) {
			ob_start();
			$item( $entry );
			// The slide takes the role; eager loading when "Lazy Load" is off.
			$html = str_replace( ' role="listitem"', '', ob_get_clean() );
			echo '<div class="swiper-slide" dir="' . $text . '">' . ( '1' === $s['slide_lazy'] ? $html : str_replace( ' loading="lazy"', ' loading="eager"', $html ) ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it is printed.
		}
		self::close( $s );
	}

	/**
	 * Settings of a carousel without an editor of its own: the defaults.
	 *
	 * @param array $own Other values.
	 * @return array
	 */
	public static function settings( array $own ) {
		$s = $own + array( 'gap' => '20' );
		foreach ( self::fields( false ) as $field ) {
			if ( isset( $field['id'] ) ) {
				$s += array( $field['id'] => isset( $field['default'] ) ? $field['default'] : '' );
			}
		}
		return $s;
	}

	/**
	 * Start a carousel. Elements with the class "swiper-slide" follow.
	 *
	 * @param array  $s       See render().
	 * @param int[]  $columns See render().
	 * @param string $label   See render().
	 * @param bool   $small   See render().
	 * @return void
	 */
	public static function open( array $s, array $columns, $label, $small = false ) {
		$rtl    = is_rtl();
		$turned = 'rtl' === $s['slide_dir'];
		$phone  = 'hide_on_mobile' === $s['nav'] ? ' is-nav-large' : '';
		$phone .= 'hide_on_mobile' === $s['dots'] ? ' is-dots-large' : '';
		$single = 1 === max( $columns );
		$css    = array(
			'--cs-gap'          => $s['gap'] . 'px',
			'--cs-size'         => $s['nav_size'] . 'px',
			'--cs-radius'       => $s['nav_radius'] . 'px',
			'--cs-color'        => $s['nav_color'],
			'--cs-hover-color'  => $s['nav_hover_color'],
			'--cs-bg'           => $s['nav_bg'],
			'--cs-hover-bg'     => $s['nav_hover_bg'],
			'--cs-border'       => $s['nav_border'],
			'--cs-hover-border' => $s['nav_hover_border'],
			'--cs-dot'          => $s['dots_color'],
			'--cs-dot-active'   => $s['dots_active'],
			'--cs-num'          => isset( $s['dots_text'] ) ? $s['dots_text'] : '',
			'--cs-num-active'   => isset( $s['dots_text_active'] ) ? $s['dots_text_active'] : '',
			'--cs-spinner'      => isset( $s['slide_spinner'] ) ? $s['slide_spinner'] : '',
		) + Columns::css( $columns, '--cs-n' );
		$style  = '';
		foreach ( $css as $property => $value ) {
			$style .= '' !== $value ? $property . ':' . $value . ';' : '';
		}
		$options = array(
			'style'    => $single ? 'standard' : $s['slide_style'],
			'effect'   => 'standard' === $s['slide_style'] || $single ? $s['slide_effect'] : 'slide',
			'rows'     => isset( $s['slide_rows'] ) ? Columns::of( $s, array( 2, 2, 1, 1 ), 'slide_rows', 2 ) : array( 1, 1, 1, 1, 1 ),
			'scroll'   => $single ? array( 1, 1, 1, 1, 1 ) : Columns::of( $s, array( 1, 1, 1, 1 ), 'slide_scroll', 1 ),
			'autoplay' => '1' === $s['autoplay'],
			'delay'    => (int) $s['autoplay_delay'],
			'speed'    => (int) $s['slide_speed'],
			'pause'    => '1' === $s['pause_hover'],
			'loop'     => '1' === $s['slide_loop'],
			'gap'      => (int) $s['gap'],
			'height'   => '1' === $s['slide_height'],
			'keys'     => '1' === $s['slide_keys'],
			'touch'    => '1' === $s['slide_touch'],
			'drag'     => '1' === $s['slide_drag'],
			'wheel'    => '1' === $s['slide_wheel'],
			'dynamic'  => '1' === $s['dots_dynamic'],
			'dots'     => $s['dots_type'],
			'photos'   => ! empty( $s['photos'] ),
			'spinner'  => isset( $s['slide_spinner'] ) && '1' === $s['slide_lazy'],
			/* translators: {{index}} and {{slidesLength}} are filled in, keep them. */
			'slide'    => __( '{{index}} of {{slidesLength}}', 'bizreview' ),
			/* translators: {{index}} is filled in, keep it. */
			'dot'      => __( 'Go to slide {{index}}', 'bizreview' ),
		);
		printf(
			'<div class="bizr-swiper bizr-swiper--%1$s%2$s%3$s%4$s" role="region" aria-roledescription="%5$s" aria-label="%6$s" style="%7$s" data-carousel="%8$s"><div class="bizr-swiper__stage"><div class="swiper" dir="%9$s"><i class="bizr-swiper__probe" aria-hidden="true"></i><div class="swiper-wrapper">',
			esc_attr( 'hide' === $s['nav'] ? 'none' : $s['nav_position'] ),
			$small ? ' bizr-swiper--small' : '',
			'center' === $options['style'] ? ' bizr-swiper--center' : '',
			esc_attr( $phone ),
			esc_attr__( 'carousel', 'bizreview' ),
			esc_attr( $label ),
			esc_attr( $style ),
			esc_attr( wp_json_encode( $options ) ),
			$rtl !== $turned ? 'rtl' : 'ltr'
		);
	}

	/**
	 * End a carousel.
	 *
	 * @param array $s Settings, as in open().
	 * @return void
	 */
	public static function close( array $s ) {
		$rtl    = is_rtl();
		$turned = 'rtl' === $s['slide_dir'];
		echo '</div></div>';
		if ( 'hide' !== $s['nav'] ) {
			$names = array( __( 'Previous slide', 'bizreview' ), __( 'Next slide', 'bizreview' ) );
			$icon  = self::ICONS[ $s['nav_icon'] ];
			foreach ( $rtl !== $turned ? array( 'next', 'prev' ) : array( 'prev', 'next' ) as $i => $to ) {
				printf(
					'<button type="button" class="bizr-swiper__arrow bizr-swiper__arrow--%1$s" data-to="%2$s" aria-label="%3$s"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="%4$s" fill="%5$s" stroke="currentColor" stroke-width="%6$s" stroke-linecap="round" stroke-linejoin="round"/></svg></button>',
					$i ? 'right' : 'left',
					esc_attr( $to ),
					esc_attr( $names[ 'next' === $to ? 1 : 0 ] ),
					esc_attr( $icon[0] ),
					$icon[2] ? 'currentColor' : 'none',
					esc_attr( $icon[1] )
				);
			}
		}
		echo '</div>' . ( 'hide' !== $s['dots'] ? '<div class="bizr-swiper__dots swiper-pagination bizr-swiper__dots--' . esc_attr( $s['dots_type'] ) . '"></div>' : '' ) . '</div>';
	}

	/**
	 * Start a slider of the classic shortcode styles.
	 *
	 * @param string $type  "one" review at a time, "three" next to each other, or
	 *                      "photos": one, chosen with the photos (.image-dots) below.
	 * @param string $label Name for screen readers.
	 * @param string $css   More classes.
	 * @return void
	 */
	public static function open_classic( $type, $label, $css = '' ) {
		self::assets();
		echo '<div class="bizr-classic' . ( $css ? ' ' . esc_attr( $css ) : '' ) . '">';
		self::open( self::classic( $type ), 'three' === $type ? array( 3, 3, 2, 1, 1 ) : array( 1, 1, 1, 1, 1 ), $label );
	}

	/**
	 * End a slider of the classic shortcode styles.
	 *
	 * @param string $type As in open_classic().
	 * @return void
	 */
	public static function close_classic( $type ) {
		self::close( self::classic( $type ) );
		echo '</div>';
	}

	/**
	 * Settings of the classic sliders.
	 *
	 * @param string $type See open_classic().
	 * @return array
	 */
	private static function classic( $type ) {
		$photos = 'photos' === $type;
		return self::settings(
			array(
				'gap'            => '30',
				'autoplay'       => $photos ? '' : '1',
				'autoplay_delay' => '5000',
				'nav'            => $photos ? 'hide' : 'show',
				'dots'           => 'one' === $type ? 'show' : 'hide',
				'photos'         => $photos,
			)
		);
	}
}
