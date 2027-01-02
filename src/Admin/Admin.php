<?php
/**
 * BizReview admin: the menu, the page the React app runs on and its REST
 * endpoints.
 *
 * The page keeps its 1.x slug (bizreview-setting-admin), option name
 * (bizreview_options) and settings group, so links and saved settings work
 * as before.
 *
 * @package BizReview
 */

namespace ThemeAtelier\BizReview\Admin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Admin entry point.
 */
class Admin {

	const PAGE_SLUG   = 'bizreview-setting-admin';
	const NEEDS_MEDIA = true;

	/**
	 * Hook in.
	 */
	public function __construct() {
		new Rest\SettingsRest();
		new Rest\ToolsRest();
		new Rest\RecordsRest();
		new Rest\WidgetsRest();
		new Rest\ReviewsRest();
		new Rest\SourcesRest();
		new Rest\ConnectRest();
		new Rest\InstagramRest();
		new Rest\FeedsRest();
		new Rest\CollectRest();

		if ( ! is_admin() ) {
			return;
		}
		new Assets();
		add_action( 'admin_menu', array( $this, 'menu' ) );
		add_action( 'admin_init', array( $this, 'register_setting' ) );
		add_action( 'in_admin_header', array( $this, 'hide_notices' ), 1000 );
	}

	/**
	 * Menu: the app's screens plus the upgrade link.
	 *
	 * @return void
	 */
	public function menu() {
		add_menu_page(
			esc_html__( 'BizReview', 'bizreview' ),
			esc_html__( 'BizReview', 'bizreview' ),
			'manage_options',
			self::PAGE_SLUG,
			array( $this, 'render' ),
			'dashicons-star-filled',
			6
		);
		$this->screen( __( 'Dashboard', 'bizreview' ) );
		$this->screen( __( 'Platforms', 'bizreview' ), '/platforms' );
		$this->screen( __( 'Widgets', 'bizreview' ), '/widgets' );
		$this->screen( __( 'Social feeds', 'bizreview' ), '/feeds' );
		$this->screen( __( 'Reviews', 'bizreview' ), '/reviews' );
		$this->screen( __( 'Collect reviews', 'bizreview' ), '/collect' );
		$this->screen( __( 'Settings', 'bizreview' ), '/settings' );
		$this->screen( __( 'Get help', 'bizreview' ), '/help' );

		do_action( 'bizreview_before_upgrade_pro_menu' );
		add_submenu_page( self::PAGE_SLUG, __( '👑 Upgrade to Pro!', 'bizreview' ), sprintf( '<span class="bizreview-get-pro-text">%s</span>', __( '👑 Upgrade to Pro!', 'bizreview' ) ), 'manage_options', BIZREVIEW_PRO_URL );
		do_action( 'bizreview_after_upgrade_pro_menu' );
	}

	/**
	 * Menu entry of one screen. The screens are fragments of one page, so
	 * WordPress gets the finished link instead of a page of its own.
	 *
	 * @param string $title Label.
	 * @param string $route Route in the app.
	 * @return void
	 */
	private function screen( $title, $route = '' ) {
		add_submenu_page( self::PAGE_SLUG, $title, $title, 'manage_options', $route ? 'admin.php?page=' . self::PAGE_SLUG . '#' . $route : self::PAGE_SLUG );
	}

	/**
	 * Register the option. The app saves through REST; this keeps the
	 * sanitizing for code that uses the settings API.
	 *
	 * @return void
	 */
	public function register_setting() {
		register_setting( 'bizreview-plugin-settings-group', 'bizreview_options', array( 'sanitize_callback' => 'bizreview_sanitize_options' ) );
	}

	/**
	 * The app fills the page: notices of other plugins would push it down.
	 *
	 * @return void
	 */
	public function hide_notices() {
		$screen = get_current_screen();
		if ( $screen && 'toplevel_page_' . self::PAGE_SLUG === $screen->id ) {
			remove_all_actions( 'admin_notices' );
			remove_all_actions( 'all_admin_notices' );
		}
	}

	/**
	 * The page: an element for the app.
	 *
	 * @return void
	 */
	public function render() {
		printf(
			'<div id="%1$s"><noscript><p style="padding:24px">%2$s</p></noscript></div>',
			esc_attr( Assets::ROOT_ID ),
			esc_html__( 'BizReview needs JavaScript to show this page.', 'bizreview' )
		);
	}

	/**
	 * This edition's part of the app's configuration.
	 *
	 * @return array
	 */
	public static function app_config() {
		return array(
			'proUrl'   => esc_url_raw( BIZREVIEW_PRO_URL ),
			// With the trash switched off WordPress deletes at once.
			'trashOff' => ! EMPTY_TRASH_DAYS,
			'records'  => array(
				'reviews' => Schema\SchemaRegistry::client_fields( Views\Records\CustomReview::fields() ),
			),
		);
	}
}
