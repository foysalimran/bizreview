<?php
/**
 * The options of a widget: what the editor shows, what may be saved and what
 * the renderer reads. `panel` is the editor tab. The editor adds what the
 * chosen source allows to the values, so options can depend on it: `provider`,
 * `can_sort`, `can_filter`, `can_name`, `can_float` ("1" or "").
 *
 * Ids are stored with every widget: add new ones, never rename.
 *
 * @package BizReview
 */

namespace ThemeAtelier\BizReview\Frontend;

use ThemeAtelier\BizReview\Admin\Schema\SchemaRegistry;
use ThemeAtelier\BizReview\Core\OwnReviews;
use ThemeAtelier\BizReview\Edition\Edition;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Widget schema.
 */
class WidgetSettings {

	/**
	 * Most columns on smaller screens when no number is set there.
	 */
	const COLUMNS = array( 6, 2, 1, 1 );

	/**
	 * Fields.
	 *
	 * @return array
	 */
	public static function fields() {
		static $fields = null;
		if ( null !== $fields && ! is_admin() ) {
			return $fields;
		}
		$cards = array( 'layout', '!=', 'badge' );

		$fields = array_merge(
			self::panel(
				'reviews',
				array(
					array(
						'id'      => 'source',
						'type'    => 'text',
						'title'   => __( 'Platform', 'bizreview' ),
						'default' => '',
						'custom'  => true,
					),
				),
				array( self::heading( __( 'Filter and order', 'bizreview' ) ) ),
				Edition::PRO ? array( self::category_field() ) : array(),
				array(
					array(
						'id'         => 'products',
						'type'       => 'select',
						'title'      => __( 'Products', 'bizreview' ),
						'default'    => 'all',
						'options'    => array(
							'all'     => __( 'Reviews of all products', 'bizreview' ),
							'current' => __( 'Only the product of the page', 'bizreview' ),
						),
						'dependency' => array( 'provider', '==', 'woocommerce' ),
					),
					self::number( 'limit', __( 'Number of reviews', 'bizreview' ), '9', 1, 50, $cards ),
					array(
						'id'         => 'min_rating',
						'type'       => 'button_set',
						'title'      => __( 'Lowest rating to show', 'bizreview' ),
						'default'    => '1',
						'options'    => array(
							'1' => __( 'All', 'bizreview' ),
							'2' => '2+',
							'3' => '3+',
							'4' => '4+',
							'5' => '5',
						),
						'dependency' => array( 'layout|can_filter', '!=|==', 'badge|1' ),
					),
					array(
						'id'         => 'sort',
						'type'       => 'select',
						'title'      => __( 'Order', 'bizreview' ),
						'default'    => 'default',
						'options'    => array(
							'default' => __( 'Default', 'bizreview' ),
							'newest'  => __( 'Newest first', 'bizreview' ),
							'highest' => __( 'Highest rating first', 'bizreview' ),
							'lowest'  => __( 'Lowest rating first', 'bizreview' ),
						),
						'dependency' => array( 'layout|can_sort', '!=|==', 'badge|1' ),
					),
					self::toggle( 'hide_empty', __( 'Hide reviews without text', 'bizreview' ), '', array( 'layout|can_filter', '!=|==', 'badge|1' ) ),
					self::number( 'min_length', __( 'Shortest review to show', 'bizreview' ), '0', 0, 1000, array( 'layout|can_filter', '!=|==', 'badge|1' ) ),
				),
				Edition::widget_fields( 'reviews' )
			),
			self::panel(
				'layout',
				array(
					array(
						'id'      => 'layout',
						'type'    => 'select',
						'title'   => __( 'Layout', 'bizreview' ),
						'default' => 'grid',
						'options' => self::layouts(),
						'custom'  => true,
					),
				),
				Columns::fields( self::COLUMNS, array( 'layout', 'any', 'grid,slider,masonry' ) ),
				array(
					self::number( 'gap', __( 'Space between cards (px)', 'bizreview' ), '20', 0, 60, $cards ),
					array(
						'id'         => 'align',
						'type'       => 'button_set',
						'title'      => __( 'Position', 'bizreview' ),
						'default'    => 'center',
						'options'    => array(
							'start'  => __( 'Start', 'bizreview' ),
							'center' => __( 'Center', 'bizreview' ),
							'end'    => __( 'End', 'bizreview' ),
						),
						'dependency' => array( 'layout|placement', '==|==', 'badge|inline' ),
					),
				),
				Edition::widget_fields( 'layout' )
			),
			self::panel( 'carousel', Carousel::fields( false, 'slider' ) ),
			self::panel(
				'placement',
				array(
					array(
						'id'      => 'placement',
						'type'    => 'select',
						'title'   => __( 'Where to show it', 'bizreview' ),
						'default' => 'inline',
						'options' => self::placements(),
						'custom'  => true,
					),
					array(
						'id'         => 'corner',
						'type'       => 'button_set',
						'title'      => __( 'Corner', 'bizreview' ),
						'default'    => 'right',
						'options'    => array(
							'left'  => __( 'Bottom left', 'bizreview' ),
							'right' => __( 'Bottom right', 'bizreview' ),
						),
						'dependency' => array( 'placement', 'any', 'floating,popup' ),
					),
					self::toggle( 'closable', __( 'Visitors can close it', 'bizreview' ), '1', array( 'placement', '!=', 'inline' ) ),
					self::toggle( 'hide_phone', __( 'Hide on phones', 'bizreview' ), '', array( 'placement', '!=', 'inline' ) ),
				),
				Edition::widget_fields( 'placement' )
			),
			self::panel(
				'content',
				array(
					self::heading( __( 'Header', 'bizreview' ) ),
					array(
						'id'          => 'heading',
						'type'        => 'text',
						'title'       => __( 'Title', 'bizreview' ),
						'placeholder' => __( 'Business name', 'bizreview' ),
						'default'     => '',
					),
					self::toggle( 'show_summary', __( 'Show the rating summary', 'bizreview' ), '1', $cards ),
					self::toggle( 'show_address', __( 'Show the address', 'bizreview' ), '', array( 'layout|show_summary|provider', '!=|==|==', 'badge|1|google' ) ),
					self::toggle( 'write_review', __( '“Write a review” button', 'bizreview' ), '1', array( 'layout|show_summary', '!=|==', 'badge|1' ) ),
					array(
						'id'          => 'write_url',
						'type'        => 'url',
						'title'       => __( 'Button link', 'bizreview' ),
						'placeholder' => 'https://',
						'default'     => '',
						'dependency'  => array( 'layout|show_summary|write_review|provider', '!=|==|==|!=', 'badge|1|1|google' ),
					),
					self::heading( __( 'Review cards', 'bizreview' ), $cards ),
					array(
						'id'         => 'avatar',
						'type'       => 'button_set',
						'title'      => __( 'Reviewer picture', 'bizreview' ),
						'default'    => 'photo',
						'options'    => array(
							'photo'   => __( 'Photo', 'bizreview' ),
							'initial' => __( 'Initial', 'bizreview' ),
							'none'    => __( 'None', 'bizreview' ),
						),
						'dependency' => $cards,
					),
					array(
						'id'         => 'name',
						'type'       => 'select',
						'title'      => __( 'Reviewer name', 'bizreview' ),
						'default'    => 'full',
						'options'    => array(
							'full'    => __( 'Full name', 'bizreview' ),
							'initial' => __( 'First name and initial (Jane D.)', 'bizreview' ),
							'first'   => __( 'First name only', 'bizreview' ),
						),
						'dependency' => array( 'layout|can_name', '!=|==', 'badge|1' ),
					),
					array(
						'id'         => 'date',
						'type'       => 'select',
						'title'      => __( 'Review date', 'bizreview' ),
						'default'    => 'relative',
						'options'    => array(
							'relative' => __( 'Time passed (2 weeks ago)', 'bizreview' ),
							'full'     => __( 'Date in the site’s format', 'bizreview' ),
							'none'     => __( 'Hidden', 'bizreview' ),
						),
						'dependency' => $cards,
					),
					self::toggle( 'show_logo', __( 'Platform logo', 'bizreview' ), '1', array( 'layout|provider', '!=|!=', 'badge|google' ) ),
					self::toggle( 'show_item', __( 'Product name', 'bizreview' ), '1', array( 'layout|provider', '!=|==', 'badge|woocommerce' ) ),
					self::toggle( 'read_more', __( '“Read more” button', 'bizreview' ), '1', $cards ),
					array(
						'id'          => 'more_url',
						'type'        => 'url',
						'title'       => __( '“Read more” link', 'bizreview' ),
						'placeholder' => 'https://',
						'default'     => '',
						'dependency'  => array( 'layout|read_more', '!=|==', 'badge|1' ),
					),
					array(
						'id'         => 'lines',
						'type'       => 'number',
						'title'      => __( 'Lines of text to show', 'bizreview' ),
						'default'    => '5',
						'min'        => 0,
						'max'        => 20,
						'step'       => 1,
						'dependency' => $cards,
					),
				),
				Edition::widget_fields( 'content' )
			),
			self::panel(
				'style',
				array(
					self::heading( __( 'Colors', 'bizreview' ) ),
					array(
						'id'      => 'scheme',
						'type'    => 'button_set',
						'title'   => __( 'Color scheme', 'bizreview' ),
						'default' => 'light',
						'options' => array(
							'light' => __( 'Light', 'bizreview' ),
							'dark'  => __( 'Dark', 'bizreview' ),
							'auto'  => __( 'Visitor’s setting', 'bizreview' ),
						),
					),
					self::color( 'accent_color', __( 'Accent', 'bizreview' ) ),
					self::color( 'star_color', __( 'Stars', 'bizreview' ) ),
					self::color( 'card_color', __( 'Card', 'bizreview' ) ),
					self::color( 'text_color', __( 'Text', 'bizreview' ) ),
					self::color( 'bg_color', __( 'Background', 'bizreview' ) ),
					self::heading( __( 'Size and spacing', 'bizreview' ) ),
					self::number( 'radius', __( 'Rounded corners (px)', 'bizreview' ), '14', 0, 40 ),
					self::number( 'font_size', __( 'Text size (px)', 'bizreview' ), '15', 12, 22 ),
					self::number( 'padding', __( 'Space above and below (px)', 'bizreview' ), '0', 0, 200 ),
					self::heading( __( 'Cards', 'bizreview' ) ),
					array(
						'id'      => 'card_style',
						'type'    => 'select',
						'title'   => __( 'Card style', 'bizreview' ),
						'default' => 'shadow',
						'options' => array(
							'shadow' => __( 'Shadow', 'bizreview' ),
							'border' => __( 'Outline', 'bizreview' ),
							'flat'   => __( 'Tinted', 'bizreview' ),
							'plain'  => __( 'No card', 'bizreview' ),
						),
					),
				),
				Edition::widget_fields( 'style' )
			)
		);
		$fields = SchemaRegistry::explain( $fields, self::hints() );
		return $fields;
	}

	/**
	 * Explanations below the titles, by field id.
	 *
	 * @return array
	 */
	private static function hints() {
		return array(
			'category'     => __( 'Show only the reviews of one category.', 'bizreview' ),
			'products'     => __( 'Choose whose reviews the widget shows.', 'bizreview' ),
			'limit'        => __( 'The widget shows at most this many reviews.', 'bizreview' ),
			'min_rating'   => __( 'Reviews with fewer stars are left out.', 'bizreview' ),
			'sort'         => __( 'Choose which reviews come first.', 'bizreview' ),
			'hide_empty'   => __( 'Leave out reviews that have only stars.', 'bizreview' ),
			'min_length'   => __( 'Leave out reviews with fewer characters. 0 shows all.', 'bizreview' ),
			'gap'          => __( 'Distance between two reviews.', 'bizreview' ),
			'align'        => __( 'Where the badge stands in its row.', 'bizreview' ),
			'corner'       => __( 'Corner of the screen in which it appears.', 'bizreview' ),
			'closable'     => __( 'Adds a small button that closes it.', 'bizreview' ),
			'hide_phone'   => __( 'Do not show it on small screens.', 'bizreview' ),
			'heading'      => __( 'Shown above the reviews. Empty shows the name of your business.', 'bizreview' ),
			'show_summary' => __( 'Average rating and number of reviews above the reviews.', 'bizreview' ),
			'show_address' => __( 'Address of your business, as on Google.', 'bizreview' ),
			'write_review' => __( 'Takes visitors to the page where they can review you.', 'bizreview' ),
			'write_url'    => __( 'The button appears when there is a link.', 'bizreview' ),
			'avatar'       => __( 'Picture next to the name.', 'bizreview' ),
			'name'         => __( 'Shorten the names to protect the privacy of your customers.', 'bizreview' ),
			'date'         => __( 'When the review was written.', 'bizreview' ),
			'show_logo'    => __( 'Shows where each review comes from.', 'bizreview' ),
			'show_item'    => __( 'Name of the reviewed product with a link to it.', 'bizreview' ),
			'read_more'    => __( 'Opens long reviews. Without it they stay cut off.', 'bizreview' ),
			'more_url'     => __( 'Page the button opens. Empty opens the whole review in its card.', 'bizreview' ),
			'lines'        => __( 'Longer reviews are cut off here. 0 shows the whole text.', 'bizreview' ),
			'scheme'       => __( 'Light, dark, or as set on the visitor’s device.', 'bizreview' ),
			'accent_color' => __( 'Buttons and links.', 'bizreview' ),
			'star_color'   => __( 'Rating stars.', 'bizreview' ),
			'card_color'   => __( 'Behind each review.', 'bizreview' ),
			'text_color'   => __( 'Names and texts.', 'bizreview' ),
			'bg_color'     => __( 'Behind the widget.', 'bizreview' ),
			'radius'       => __( '0 makes square corners.', 'bizreview' ),
			'font_size'    => __( 'Size of the review text. The rest follows it.', 'bizreview' ),
			'padding'      => __( 'Empty space above and below the widget.', 'bizreview' ),
			'card_style'   => __( 'Look of the box around each review.', 'bizreview' ),
		);
	}

	/**
	 * Layout names.
	 *
	 * @return array
	 */
	public static function layouts() {
		return array(
			'grid'    => __( 'Grid', 'bizreview' ),
			'slider'  => __( 'Slider', 'bizreview' ),
			'list'    => __( 'List', 'bizreview' ),
			'masonry' => __( 'Masonry', 'bizreview' ),
			'badge'   => __( 'Rating badge', 'bizreview' ),
		) + Edition::layouts();
	}

	/**
	 * Where a widget can be shown.
	 *
	 * @return array
	 */
	public static function placements() {
		return array(
			'inline'   => __( 'Where I insert it', 'bizreview' ),
			'floating' => __( 'Floating badge on every page', 'bizreview' ),
		) + Edition::placements();
	}

	/**
	 * Mark fields with their panel.
	 *
	 * @param string $panel  Panel id.
	 * @param array  ...$sets Field lists.
	 * @return array
	 */
	private static function panel( $panel, ...$sets ) {
		return array_map(
			static function ( $field ) use ( $panel ) {
				$field['panel'] = $panel;
				return $field;
			},
			array_merge( ...$sets )
		);
	}

	/**
	 * Card title.
	 *
	 * @param string     $title      Title.
	 * @param array|null $dependency When to show it.
	 * @return array
	 */
	public static function heading( $title, $dependency = null ) {
		return self::with(
			array(
				'type'  => 'heading',
				'title' => $title,
			),
			$dependency
		);
	}

	/**
	 * Whole number.
	 *
	 * @param string     $id         Id.
	 * @param string     $title      Label.
	 * @param string     $initial    Default.
	 * @param int        $min        Minimum.
	 * @param int        $max        Maximum.
	 * @param array|null $dependency When to show it.
	 * @return array
	 */
	public static function number( $id, $title, $initial, $min, $max, $dependency = null ) {
		return self::with(
			array(
				'id'      => $id,
				'type'    => 'number',
				'title'   => $title,
				'default' => $initial,
				'min'     => $min,
				'max'     => $max,
				'step'    => 1,
			),
			$dependency
		);
	}

	/**
	 * Switch, "1" or "".
	 *
	 * @param string     $id         Id.
	 * @param string     $title      Label.
	 * @param string     $initial    Default.
	 * @param array|null $dependency When to show it.
	 * @return array
	 */
	public static function toggle( $id, $title, $initial, $dependency = null ) {
		return self::with(
			array(
				'id'      => $id,
				'type'    => 'switcher',
				'title'   => $title,
				'default' => $initial,
			),
			$dependency
		);
	}

	/**
	 * Color. Empty means the color of the scheme.
	 *
	 * @param string $id    Id.
	 * @param string $title Label.
	 * @return array
	 */
	public static function color( $id, $title ) {
		return array(
			'id'      => $id,
			'type'    => 'color',
			'title'   => $title,
			'default' => '',
		);
	}

	/**
	 * Add a dependency.
	 *
	 * @param array      $field      Field.
	 * @param array|null $dependency Dependency.
	 * @return array
	 */
	public static function with( array $field, $dependency ) {
		if ( $dependency ) {
			$field['dependency'] = $dependency;
		}
		return $field;
	}

	/**
	 * Category of the site's own reviews.
	 *
	 * @return array
	 */
	private static function category_field() {
		$options = array( '0' => __( 'All categories', 'bizreview' ) );
		$terms   = is_admin() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ? get_terms(
			array(
				'taxonomy'   => OwnReviews::TAXONOMY,
				'hide_empty' => false,
			)
		) : array();
		foreach ( is_array( $terms ) ? $terms : array() as $term ) {
			$options[ $term->term_id ] = $term->name;
		}
		return array(
			'id'         => 'category',
			'type'       => 'select',
			'title'      => __( 'Category', 'bizreview' ),
			'default'    => '0',
			'options'    => $options,
			'dependency' => array( 'provider', '==', 'own' ),
		);
	}

	/**
	 * Defaults.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array_column( SchemaRegistry::by_id( self::fields() ), 'default', 'id' );
	}

	/**
	 * A complete and valid set of settings.
	 *
	 * @param mixed $values Stored or submitted values.
	 * @return array
	 */
	public static function sanitize( $values ) {
		$values = is_array( $values ) ? $values : array();
		$clean  = array();
		foreach ( SchemaRegistry::by_id( self::fields() ) as $id => $field ) {
			if ( ! array_key_exists( $id, $values ) ) {
				$clean[ $id ] = $field['default'];
			} elseif ( 'color' === $field['type'] ) {
				$clean[ $id ] = bizreview_sanitize_css_color( is_scalar( $values[ $id ] ) ? $values[ $id ] : '' );
			} elseif ( 'category' === $id ) {
				// The list of categories is only loaded in the admin.
				$clean[ $id ] = (string) ( is_scalar( $values[ $id ] ) ? absint( $values[ $id ] ) : 0 );
			} else {
				$clean[ $id ] = SchemaRegistry::sanitize( $field, $values[ $id ] );
			}
		}
		// Site-wide widgets are badges or single reviews, whatever was chosen before.
		if ( 'popup' === $clean['placement'] ) {
			$clean['layout']       = 'grid';
			$clean['show_summary'] = '';
			$clean['heading']      = '';
		} elseif ( 'inline' !== $clean['placement'] ) {
			$clean['layout'] = 'badge';
		}
		return $clean;
	}
}
