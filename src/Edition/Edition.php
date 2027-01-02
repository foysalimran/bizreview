<?php
/**
 * What the PHP code shared with BizReview Pro asks about the edition. This
 * file is not copied to Pro.
 *
 * @package BizReview
 */

namespace ThemeAtelier\BizReview\Edition;

use ThemeAtelier\BizReview\Admin\Views\Records\CustomReview;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Edition facts.
 */
class Edition {

	const PRO = false;

	/**
	 * Records the admin can edit: route => class with POST_TYPE and fields().
	 *
	 * @return array
	 */
	public static function record_types() {
		return array( 'reviews' => CustomReview::class );
	}

	/**
	 * More providers.
	 *
	 * @return array
	 */
	public static function providers() {
		return array();
	}

	/**
	 * Several sources in one widget.
	 *
	 * @param array $settings Widget settings.
	 * @return null
	 */
	public static function combine( array $settings ) {
		unset( $settings );
		return null;
	}

	/**
	 * More widget options of an editor tab.
	 *
	 * @param string $panel Panel id.
	 * @return array[]
	 */
	public static function widget_fields( $panel ) {
		unset( $panel );
		return array();
	}

	/**
	 * More layouts, by id.
	 *
	 * @return array
	 */
	public static function layouts() {
		return array();
	}

	/**
	 * More ways to place a widget on the site.
	 *
	 * @return array
	 */
	public static function placements() {
		return array();
	}

	/**
	 * Print a layout of this edition.
	 *
	 * @param array    $s       Settings.
	 * @param array    $reviews Reviews.
	 * @param callable $card    Prints one review.
	 * @return bool False when the layout is one both editions have.
	 */
	public static function print_items( array $s, array $reviews, callable $card ) {
		unset( $s, $reviews, $card );
		return false;
	}

	/**
	 * More below the text of a review.
	 *
	 * @param array $review Review.
	 * @param array $s      Settings.
	 * @return void
	 */
	public static function card_extras( array $review, array $s ) {
		unset( $review, $s );
	}

	/**
	 * More classes of a widget.
	 *
	 * @param array $s Settings.
	 * @return string[]
	 */
	public static function widget_classes( array $s ) {
		unset( $s );
		return array();
	}

	/**
	 * More styles and scripts of a widget.
	 *
	 * @return void
	 */
	public static function widget_assets() {
	}

	/**
	 * More styles and scripts of a carousel.
	 *
	 * @return void
	 */
	public static function carousel_assets() {
	}

	/**
	 * Which of the site-wide widgets the current page shows. One at a time
	 * here: the one saved last.
	 *
	 * @param array[] $widgets Settings by widget ID, the last saved first.
	 * @return array[]
	 */
	public static function sitewide( array $widgets ) {
		return array_slice( $widgets, 0, 1, true );
	}

	/**
	 * Hook in what only this edition has.
	 *
	 * @return void
	 */
	public static function init() {
	}

	/**
	 * More settings for collecting reviews.
	 *
	 * @param string $panel form|request|shop.
	 * @return array[]
	 */
	public static function collect_fields( $panel ) {
		unset( $panel );
		return array();
	}

	/**
	 * Print more fields in the review form.
	 *
	 * @param string $id Prefix for ids.
	 * @return void
	 */
	public static function form_fields( $id ) {
		unset( $id );
	}

	/**
	 * Check them before a review is saved.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return true|\WP_Error
	 */
	public static function form_check( $request ) {
		unset( $request );
		return true;
	}

	/**
	 * Save them.
	 *
	 * @param int              $id      Review ID.
	 * @param \WP_REST_Request $request Request.
	 * @return void
	 */
	public static function form_saved( $id, $request ) {
		unset( $id, $request );
	}

	/**
	 * Photos of a review.
	 *
	 * @param string $type post|comment.
	 * @param int    $id   ID.
	 * @return array[] Pairs of small and large image address.
	 */
	public static function review_photos( $type, $id ) {
		unset( $type, $id );
		return array();
	}

	/**
	 * Notes about a product review.
	 *
	 * @param int $id Comment ID.
	 * @return string[]
	 */
	public static function review_notes( $id ) {
		unset( $id );
		return array();
	}

	/**
	 * More networks.
	 *
	 * @return array
	 */
	public static function networks() {
		return array();
	}

	/**
	 * What Pro can connect as well: told, not shown as a form.
	 *
	 * @param string $network Network.
	 * @return array[] id, title, note, icon, locked.
	 */
	public static function locked_ways( $network ) {
		$ways = array(
			'facebook' => array(
				'id'     => 'events',
				'title'  => __( 'Events', 'bizreview' ),
				'note'   => __( 'Of your Page', 'bizreview' ),
				'icon'   => 'calendar',
				'locked' => __( 'BizReview Pro shows the coming events of your Page with date, time and place.', 'bizreview' ),
			),
		);
		return isset( $ways[ $network ] ) ? array( $ways[ $network ] ) : array();
	}

	/**
	 * More options of a feed.
	 *
	 * @param string $panel Editor tab.
	 * @return array[]
	 */
	public static function feed_fields( $panel ) {
		unset( $panel );
		return array();
	}

	/**
	 * More layouts of a feed.
	 *
	 * @return array
	 */
	public static function feed_layouts() {
		return array();
	}

	/**
	 * More things a click on a post can do.
	 *
	 * @return array
	 */
	public static function feed_clicks() {
		return array();
	}

	/**
	 * More accounts in one feed.
	 *
	 * @param array $s Settings.
	 * @return string[] Source ids.
	 */
	public static function feed_more( array $s ) {
		unset( $s );
		return array();
	}

	/**
	 * Filter and sort the posts.
	 *
	 * @param array[] $posts Posts.
	 * @param array   $s     Settings.
	 * @return array[]
	 */
	public static function feed_posts( array $posts, array $s ) {
		unset( $s );
		return $posts;
	}

	/**
	 * More classes of a feed.
	 *
	 * @param array $s Settings.
	 * @return string[]
	 */
	public static function feed_classes( array $s ) {
		unset( $s );
		return array();
	}

	/**
	 * More styles and scripts of a feed.
	 *
	 * @param array $s Settings.
	 * @return void
	 */
	public static function feed_assets( array $s ) {
		unset( $s );
	}

	/**
	 * More attributes of the list of posts.
	 *
	 * @param array   $s     Settings.
	 * @param array[] $posts Posts.
	 * @return string Escaped.
	 */
	public static function feed_items_attrs( array $s, array $posts ) {
		unset( $s, $posts );
		return '';
	}

	/**
	 * More attributes of a post.
	 *
	 * @param array $post Post.
	 * @param array $s    Settings.
	 * @return string Escaped.
	 */
	public static function feed_post_attrs( array $post, array $s ) {
		unset( $post, $s );
		return '';
	}

	/**
	 * More at the end of a post.
	 *
	 * @param array $post Post.
	 * @param array $s    Settings.
	 * @return void
	 */
	public static function feed_post_extras( array $post, array $s ) {
		unset( $post, $s );
	}

	/**
	 * More below the posts.
	 *
	 * @param array   $s     Settings.
	 * @param array[] $posts Posts.
	 * @return void
	 */
	public static function feed_after( array $s, array $posts ) {
		unset( $s, $posts );
	}
}
