<?php
/**
 * The options of a feed: what the editor shows, what may be saved and what the
 * renderer reads. Ids are stored with every feed: add new ones, never rename.
 *
 * @package BizReview
 */

namespace ThemeAtelier\BizReview\Feeds;

use ThemeAtelier\BizReview\Admin\Schema\SchemaRegistry;
use ThemeAtelier\BizReview\Edition\Edition;
use ThemeAtelier\BizReview\Frontend\Carousel;
use ThemeAtelier\BizReview\Frontend\Columns;
use ThemeAtelier\BizReview\Frontend\WidgetSettings as W;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Feed schema.
 */
class FeedSettings {

	/**
	 * Most columns on smaller screens when no number is set there. Posts with
	 * text below the picture stand alone on a phone.
	 */
	const COLUMNS      = array( 6, 3, 2, 2 );
	const COLUMNS_TEXT = array( 6, 3, 2, 1 );
	const TEXT_CARDS   = 'card,post';

	/**
	 * The columns option.
	 *
	 * @return array[]
	 */
	private static function columns_fields() {
		$fields                 = Columns::fields( self::COLUMNS, array( 'layout', '!=', 'list' ) );
		$fields[0]['auto_when'] = array(
			'dependency' => array( 'card', 'any', self::TEXT_CARDS ),
			'auto'       => self::COLUMNS_TEXT,
		);
		return $fields;
	}

	/**
	 * Columns on each screen.
	 *
	 * @param array $s Settings.
	 * @return int[]
	 */
	public static function columns( array $s ) {
		if ( 'list' === $s['layout'] ) {
			return array( 1, 1, 1, 1, 1 );
		}
		return Columns::of( $s, in_array( $s['card'], explode( ',', self::TEXT_CARDS ), true ) ? self::COLUMNS_TEXT : self::COLUMNS );
	}

	/**
	 * Fields by editor tab.
	 *
	 * @return array
	 */
	public static function fields() {
		static $fields = null;
		if ( null !== $fields ) {
			return $fields;
		}
		$text   = array( 'card', '!=', 'photo' );
		$panels = array(
			'posts'   => array(
				array(
					'id'      => 'source',
					'type'    => 'text',
					'title'   => __( 'Account', 'bizreview' ),
					'default' => '',
					'custom'  => true,
				),
				W::number( 'limit', __( 'Number of posts', 'bizreview' ), '9', 1, 50 ),
				self::choice(
					'show',
					__( 'Show', 'bizreview' ),
					'all',
					array(
						'all'    => __( 'Everything', 'bizreview' ),
						'images' => __( 'Photos', 'bizreview' ),
						'videos' => __( 'Videos', 'bizreview' ),
					)
				),
			),
			'layout'  => array_merge(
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
				self::columns_fields(),
				array(
					W::number( 'gap', __( 'Space between posts (px)', 'bizreview' ), '16', 0, 60 ),
					self::choice(
						'ratio',
						__( 'Shape of the pictures', 'bizreview' ),
						'auto',
						array(
							'auto'     => __( 'As on the network', 'bizreview' ),
							'square'   => __( 'Square', 'bizreview' ),
							'portrait' => __( 'Portrait (4:5)', 'bizreview' ),
							'tall'     => __( 'Tall (9:16)', 'bizreview' ),
							'wide'     => __( 'Wide (16:9)', 'bizreview' ),
						),
						array( 'layout', '!=', 'masonry' ),
						'select'
					),
				)
			),
			'carousel' => Carousel::fields( true ),
			'content' => array(
				W::heading( __( 'Header', 'bizreview' ) ),
				W::toggle( 'show_header', __( 'Show the profile', 'bizreview' ), '1' ),
				array(
					'id'          => 'heading',
					'type'        => 'text',
					'title'       => __( 'Title', 'bizreview' ),
					'placeholder' => __( 'Name of the account', 'bizreview' ),
					'default'     => '',
				),
				W::toggle( 'show_cover', __( 'Cover photo', 'bizreview' ), '1', array( 'show_header|platform', '==|==', '1|facebook' ) ),
				W::toggle( 'show_bio', __( 'Description', 'bizreview' ), '', array( 'show_header', '==', '1' ) ),
				W::toggle( 'show_counts', __( 'Likes and followers', 'bizreview' ), '1', array( 'show_header', '==', '1' ) ),
				W::toggle( 'follow', __( '“Follow” button', 'bizreview' ), '1', array( 'show_header', '==', '1' ) ),
				W::heading( __( 'Posts', 'bizreview' ) ),
				self::choice( 'click', __( 'A click on a post', 'bizreview' ), 'play', self::clicks(), null, 'select' ),
				W::toggle( 'show_text', __( 'Text', 'bizreview' ), '1', $text ),
				W::number( 'lines', __( 'Lines of text', 'bizreview' ), '3', 1, 20, array( 'card|show_text', '!=|==', 'photo|1' ) ),
				W::toggle( 'show_date', __( 'Date', 'bizreview' ), '1', $text ),
				self::choice(
					'date_style',
					__( 'Written as', 'bizreview' ),
					'date',
					array(
						'date' => __( 'Date', 'bizreview' ),
						'ago'  => __( '“2 days ago”', 'bizreview' ),
					),
					array( 'card|show_date', '!=|==', 'photo|1' )
				),
				W::toggle( 'show_stats', __( 'Likes, comments and views', 'bizreview' ), '1', $text ),
			),
			'style'   => array(
				self::choice(
					'card',
					__( 'Posts', 'bizreview' ),
					'card',
					array(
						'card'    => __( 'Text below the picture', 'bizreview' ),
						'post'    => __( 'With name and picture of the author', 'bizreview' ),
						'overlay' => __( 'Text on the picture', 'bizreview' ),
						'photo'   => __( 'Only the picture', 'bizreview' ),
					),
					null,
					'select'
				),
				self::choice(
					'scheme',
					__( 'Colors', 'bizreview' ),
					'light',
					array(
						'light' => __( 'Light', 'bizreview' ),
						'dark'  => __( 'Dark', 'bizreview' ),
						'auto'  => __( 'Visitor’s setting', 'bizreview' ),
					)
				),
				self::choice(
					'card_style',
					__( 'Card style', 'bizreview' ),
					'border',
					array(
						'shadow' => __( 'Shadow', 'bizreview' ),
						'border' => __( 'Outline', 'bizreview' ),
						'plain'  => __( 'No card', 'bizreview' ),
					),
					array( 'card', 'any', 'card,post' )
				),
				W::color( 'accent_color', __( 'Button', 'bizreview' ) ),
				W::color( 'card_color', __( 'Card', 'bizreview' ) ),
				W::color( 'text_color', __( 'Text', 'bizreview' ) ),
				W::color( 'bg_color', __( 'Background', 'bizreview' ) ),
				W::number( 'radius', __( 'Rounded corners (px)', 'bizreview' ), '12', 0, 40 ),
				W::number( 'font_size', __( 'Text size (px)', 'bizreview' ), '15', 12, 22 ),
				W::number( 'padding', __( 'Space above and below (px)', 'bizreview' ), '0', 0, 200 ),
			),
		);
		$fields = array();
		foreach ( $panels as $panel => $list ) {
			foreach ( array_merge( $list, Edition::feed_fields( $panel ) ) as $field ) {
				$field['panel'] = $panel;
				$fields[]       = $field;
			}
		}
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
			'limit'        => __( 'The feed shows at most this many posts.', 'bizreview' ),
			'show'         => __( 'Show all posts, or only photos or videos.', 'bizreview' ),
			'gap'          => __( 'Distance between two posts.', 'bizreview' ),
			'ratio'        => __( 'All pictures are cut to this shape.', 'bizreview' ),
			'show_header'  => __( 'Picture, name and numbers of the account above the posts.', 'bizreview' ),
			'heading'      => __( 'Shown above the posts. Empty shows the name of the account.', 'bizreview' ),
			'show_cover'   => __( 'Large picture of your Facebook Page above the profile.', 'bizreview' ),
			'show_bio'     => __( 'Text from the profile.', 'bizreview' ),
			'show_counts'  => __( 'Numbers next to the name of the account.', 'bizreview' ),
			'follow'       => __( 'Takes visitors to your profile.', 'bizreview' ),
			'click'        => __( 'Videos of YouTube and TikTok can play on your page. Other posts open on their network.', 'bizreview' ),
			'show_text'    => __( 'Title or text of the post.', 'bizreview' ),
			'lines'        => __( 'Longer texts are cut off here.', 'bizreview' ),
			'show_date'    => __( 'When the post was published.', 'bizreview' ),
			'date_style'   => __( 'The day, or the time that has passed.', 'bizreview' ),
			'show_stats'   => __( 'Numbers below each post.', 'bizreview' ),
			'card'         => __( 'What a post consists of.', 'bizreview' ),
			'scheme'       => __( 'Light, dark, or as set on the visitor’s device.', 'bizreview' ),
			'card_style'   => __( 'Look of the box around each post.', 'bizreview' ),
			'accent_color' => __( '“Follow” and other buttons.', 'bizreview' ),
			'card_color'   => __( 'Behind each post.', 'bizreview' ),
			'text_color'   => __( 'Names and texts.', 'bizreview' ),
			'bg_color'     => __( 'Behind the feed.', 'bizreview' ),
			'radius'       => __( '0 makes square corners.', 'bizreview' ),
			'font_size'    => __( 'Size of the text. The rest follows it.', 'bizreview' ),
			'padding'      => __( 'Empty space above and below the feed.', 'bizreview' ),
		);
	}

	/**
	 * A choice.
	 *
	 * @param string     $id         Id.
	 * @param string     $title      Label.
	 * @param string     $initial    Default.
	 * @param array      $options    Options.
	 * @param array|null $dependency When to show it.
	 * @param string     $type       button_set|select.
	 * @return array
	 */
	public static function choice( $id, $title, $initial, array $options, $dependency = null, $type = 'button_set' ) {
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
	 * Layouts.
	 *
	 * @return array
	 */
	public static function layouts() {
		return array(
			'grid'    => __( 'Grid', 'bizreview' ),
			'masonry' => __( 'Masonry', 'bizreview' ),
			'slider'  => __( 'Slider', 'bizreview' ),
			'list'    => __( 'List', 'bizreview' ),
		) + Edition::feed_layouts();
	}

	/**
	 * What a click does.
	 *
	 * @return array
	 */
	private static function clicks() {
		return array(
			'play' => __( 'Plays videos on your page', 'bizreview' ),
			'open' => __( 'Opens the network', 'bizreview' ),
		) + Edition::feed_clicks();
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
	 * Design a new feed starts with, by network.
	 *
	 * @return array
	 */
	public static function starts() {
		return array(
			'instagram' => array(
				'columns' => '4',
				'gap'     => '8',
				'card'    => 'overlay',
				'limit'   => '8',
				'radius'  => '8',
			),
			'facebook'  => array(
				'layout'     => 'masonry',
				'card'       => 'post',
				'date_style' => 'ago',
				'show_bio'   => '1',
				'lines'      => '5',
			),
			'youtube'   => array(
				'lines'      => '2',
				'card_style' => 'plain',
			),
			'x'         => array( 'layout' => 'masonry' ),
			'tiktok'    => array(
				'columns' => '4',
				'card'    => 'overlay',
				'limit'   => '8',
			),
		);
	}

	/**
	 * Ready designs.
	 *
	 * @return array[] name, values.
	 */
	public static function looks() {
		return array(
			array(
				'name'   => __( 'Cards', 'bizreview' ),
				'values' => array(),
			),
			array(
				'name'   => __( 'Posts with author', 'bizreview' ),
				'values' => array(
					'layout' => 'masonry',
					'card'   => 'post',
				),
			),
			array(
				'name'   => __( 'Photo wall', 'bizreview' ),
				'values' => array(
					'columns' => '4',
					'gap'     => '4',
					'card'    => 'photo',
					'ratio'   => 'square',
					'radius'  => '0',
				),
			),
			array(
				'name'   => __( 'Text on photo', 'bizreview' ),
				'values' => array(
					'card'  => 'overlay',
					'ratio' => 'portrait',
				),
			),
			array(
				'name'   => __( 'Slider', 'bizreview' ),
				'values' => array(
					'layout'     => 'slider',
					'card_style' => 'shadow',
				),
			),
			array(
				'name'   => __( 'News list', 'bizreview' ),
				'values' => array(
					'layout'     => 'list',
					'ratio'      => 'square',
					'card_style' => 'plain',
				),
			),
			array(
				'name'   => __( 'Night', 'bizreview' ),
				'values' => array(
					'layout'       => 'masonry',
					'scheme'       => 'dark',
					'bg_color'     => '#0b1220',
					'accent_color' => '#7dd3fc',
					'padding'      => '32',
				),
			),
		);
	}

	/**
	 * Ids a ready design sets back.
	 *
	 * @return string[]
	 */
	public static function design_ids() {
		return array_merge( Columns::ids(), array( 'layout', 'gap', 'ratio', 'card', 'scheme', 'card_style', 'accent_color', 'card_color', 'text_color', 'bg_color', 'radius', 'font_size', 'padding' ) );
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
			} else {
				$clean[ $id ] = SchemaRegistry::sanitize( $field, $values[ $id ] );
			}
		}
		return $clean;
	}
}
