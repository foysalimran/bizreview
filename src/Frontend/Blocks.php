<?php
/**
 * What the blocks share: their category, the editor script and styles, and
 * the scripts that make the preview in the editor work like the page.
 *
 * @package BizReview
 */

namespace ThemeAtelier\BizReview\Frontend;

use ThemeAtelier\BizReview\Collect\Settings;
use ThemeAtelier\BizReview\Core\WidgetStore;
use ThemeAtelier\BizReview\Feeds\FeedRenderer;
use ThemeAtelier\BizReview\Feeds\FeedStore;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Block editor.
 */
class Blocks {

	const HANDLE   = 'bizreview-blocks';
	const CATEGORY = 'bizreview';

	/**
	 * Hook in.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ), 5 );
		add_filter( 'block_categories_all', array( __CLASS__, 'category' ) );
		add_action( 'enqueue_block_editor_assets', array( __CLASS__, 'editor_data' ) );
		add_action( 'enqueue_block_assets', array( __CLASS__, 'canvas' ) );
		add_action(
			'rest_api_init',
			static function () {
				register_rest_route(
					'bizreview/v1',
					'/blocks',
					array(
						'methods'             => 'GET',
						'callback'            => array( __CLASS__, 'data' ),
						'permission_callback' => static function () {
							return current_user_can( 'edit_posts' );
						},
					)
				);
			}
		);
	}

	/**
	 * Register the shared script and stylesheet.
	 *
	 * @return void
	 */
	public static function register() {
		wp_register_script(
			self::HANDLE,
			BIZREVIEW_DIR_URL . 'view/blocks/shared.js',
			array( 'wp-api-fetch', 'wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-i18n', 'wp-server-side-render' ),
			BIZREVIEW_VERSION,
			true
		);
		wp_set_script_translations( self::HANDLE, 'bizreview' );
		wp_register_style( self::HANDLE, BIZREVIEW_DIR_URL . 'view/blocks/editor.css', array(), BIZREVIEW_VERSION );
	}

	/**
	 * Register the script of a block.
	 *
	 * @param string $name   Folder in view/blocks.
	 * @param string $handle Script handle.
	 * @return void
	 */
	public static function script( $name, $handle ) {
		wp_register_script( $handle, BIZREVIEW_DIR_URL . 'view/blocks/' . $name . '/index.js', array( self::HANDLE ), BIZREVIEW_VERSION, true );
		wp_set_script_translations( $handle, 'bizreview' );
	}

	/**
	 * A group of its own in the list of blocks.
	 *
	 * @param array[] $categories Categories.
	 * @return array[]
	 */
	public static function category( $categories ) {
		if ( ! in_array( self::CATEGORY, array_column( $categories, 'slug' ), true ) ) {
			$categories[] = array(
				'slug'  => self::CATEGORY,
				'title' => 'BizReview',
			);
		}
		return $categories;
	}

	/**
	 * What a block can show: only names, no settings or accounts, because
	 * everyone who writes posts can read it.
	 *
	 * @return array { widgets, feeds, form }
	 */
	public static function data() {
		$list = static function ( array $titles ) {
			$items = array();
			foreach ( $titles as $id => $title ) {
				$items[] = array(
					'id'      => $id,
					'title'   => html_entity_decode( $title, ENT_QUOTES, 'UTF-8' ),
					// The preview loads again when this changes.
					'changed' => (string) get_post_field( 'post_modified_gmt', $id ),
				);
			}
			return $items;
		};
		return array(
			'widgets' => $list( WidgetStore::titles() ),
			'feeds'   => $list( FeedStore::titles() ),
			'form'    => substr( wp_hash( (string) wp_json_encode( Settings::all() ) ), 0, 8 ),
		);
	}

	/**
	 * Data of the editor script.
	 *
	 * @return void
	 */
	public static function editor_data() {
		$data = self::data() + array( 'admin' => current_user_can( 'manage_options' ) ? admin_url( 'admin.php?page=bizreview-setting-admin' ) : '' );
		wp_add_inline_script( self::HANDLE, 'window.bizreviewBlocks = ' . wp_json_encode( $data, JSON_HEX_TAG | JSON_HEX_AMP ) . ';', 'before' );
	}

	/**
	 * Load what visitors get into the editor, where WordPress passes it on to
	 * the frame with the content. On the website each block loads its own.
	 *
	 * @return void
	 */
	public static function canvas() {
		if ( ! is_admin() ) {
			return;
		}
		wp_enqueue_style( self::HANDLE );
		// One style of each kind: modern, classic, masonry and slider.
		foreach ( array( 'grid', '1', '8', '9' ) as $style ) {
			bizreview_enqueue_style_assets( $style );
		}
		Assets::enqueue( 'slider' );
		FeedRenderer::assets(
			array(
				'layout' => 'slider',
				'click'  => 'popup',
			)
		);
	}
}
