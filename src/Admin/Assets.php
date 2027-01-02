<?php
/**
 * Loads the React admin app and its `window.bizreviewAdmin` configuration.
 *
 * The source is in bizreview-admin/, the built files in src/Admin/assets/app/
 * (tools/build-admin.sh).
 *
 * @package BizReview
 */

namespace ThemeAtelier\BizReview\Admin;

use ThemeAtelier\BizReview\Admin\Rest\AbstractRestController;
use ThemeAtelier\BizReview\Admin\Rest\SettingsRest;
use ThemeAtelier\BizReview\Admin\Rest\ToolsRest;

use ThemeAtelier\BizReview\Feeds\Networks;
use ThemeAtelier\BizReview\Sources\Platforms;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Admin app assets.
 */
class Assets {

	const HANDLE  = 'bizreview-admin-app';
	const ROOT_ID = 'bizreview_admin_app';

	/**
	 * Hook in.
	 */
	public function __construct() {
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
	}

	/**
	 * File version: the build time changes with every build, the plugin
	 * version only with a release.
	 *
	 * @param string $file File name in the app folder.
	 * @return string
	 */
	private static function version( $file ) {
		$path = BIZREVIEW_DIR_PATH . 'src/Admin/assets/app/' . $file;
		return BIZREVIEW_VERSION . ( is_readable( $path ) ? '.' . filemtime( $path ) : '' );
	}

	/**
	 * Enqueue the app on the BizReview page only.
	 *
	 * @param string $hook Current admin page hook.
	 * @return void
	 */
	public function enqueue( $hook ) {
		if ( 'toplevel_page_' . Admin::PAGE_SLUG !== $hook ) {
			return;
		}
		if ( Admin::NEEDS_MEDIA ) {
			wp_enqueue_media();
		}

		$url = BIZREVIEW_DIR_URL . 'src/Admin/assets/app/';
		wp_enqueue_style( self::HANDLE, $url . 'bizreview-admin-app.css', array(), self::version( 'bizreview-admin-app.css' ) );
		wp_enqueue_script( self::HANDLE, $url . 'bizreview-admin-app.js', array( 'wp-i18n' ), self::version( 'bizreview-admin-app.js' ), true );
		wp_set_script_translations( self::HANDLE, 'bizreview', BIZREVIEW_DIR_PATH . 'languages' );
		wp_add_inline_script( self::HANDLE, 'window.bizreviewAdmin = ' . wp_json_encode( self::config(), JSON_HEX_TAG | JSON_HEX_AMP ) . ';', 'before' );
	}

	/**
	 * What the app needs to start. `bootstrap` holds the first answer of two
	 * endpoints, so the first screen needs no request.
	 *
	 * @return array
	 */
	private static function config() {
		$settings = SettingsRest::payload();
		return array_merge(
			array(
				'restUrl'     => esc_url_raw( rest_url( AbstractRestController::NS ) ),
				'nonce'       => wp_create_nonce( 'wp_rest' ),
				'adminUrl'    => admin_url(),
				'version'     => BIZREVIEW_VERSION,
				'settingsNav' => $settings['schema'],
				'platforms'   => array_map(
					static function ( $platform ) {
						return array_intersect_key( $platform, array( 'color' => 1, 'letter' => 1 ) );
					},
					Platforms::all() + Networks::looks()
				),
				'bootstrap'   => array(
					'/settings' => $settings,
					'/builders' => ToolsRest::builders_payload(),
				),
			),
			Admin::app_config()
		);
	}
}
