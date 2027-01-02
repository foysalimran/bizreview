<?php
/*
Plugin Name:  BizReview – Google Reviews Widget & Social Feeds
Plugin URI:   https://wordpress.org/plugins/bizreview/
Description:  Show Google reviews and social feeds in grids, sliders and badges, and collect new reviews with a form. Block, shortcode and Elementor.
Version:      2.0.0
Author:       ThemeAtelier
Author URI:   https://themeatelier.net/
License:      GPL2
License URI:  https://www.gnu.org/licenses/gpl-2.0.html
Text Domain:  bizreview
Domain Path:  /languages
*/

// Block Direct access
if (!defined('ABSPATH')) {
    die('You should not access this file directly!.');
}

// BizReview Pro includes every feature of the free version. When Pro is
// active it takes over, so nothing from the free version is loaded.
if (!function_exists('is_plugin_active')) {
    require_once ABSPATH . 'wp-admin/includes/plugin.php';
}
if (is_plugin_active('bizreview-pro/bizreview-pro.php') || is_plugin_active_for_network('bizreview-pro/bizreview-pro.php')) {
    return;
}

// Define bizreview version
if (!defined('BIZREVIEW_VERSION'))
    define('BIZREVIEW_VERSION', '2.0.0');

// Sales page of BizReview Pro.
if (!defined('BIZREVIEW_PRO_URL'))
    define('BIZREVIEW_PRO_URL', 'https://themeatelier.net/downloads/bizreview/');


// Define constants for plugin directory path.
if (!defined('BIZREVIEW_DIR_PATH'))
    define('BIZREVIEW_DIR_PATH', plugin_dir_path(__FILE__));

// Define constants for view directory path.
if (!defined('BIZREVIEW_VIEW_DIR_PATH'))
    define('BIZREVIEW_VIEW_DIR_PATH', BIZREVIEW_DIR_PATH . 'view/');

// Define constants for plugin directory path.
if (!defined('BIZREVIEW_EW_DIR_PATH'))
    define('BIZREVIEW_EW_DIR_PATH', BIZREVIEW_VIEW_DIR_PATH . 'elementor-widgets/');

// Define constants for Google Frontend directory path.
if (!defined('BIZREVIEW_GF_DIR_PATH'))
    define('BIZREVIEW_GF_DIR_PATH', BIZREVIEW_VIEW_DIR_PATH . 'google-frontend/');

// Define constants for plugin dirname.
if (!defined('BIZREVIEW_DIR_NAME'))
    define('BIZREVIEW_DIR_NAME', dirname(__FILE__));

// Define constants for plugin directory path.
if (!defined('BIZREVIEW_DIR_URL'))
    define('BIZREVIEW_DIR_URL', plugin_dir_url(__FILE__));

// Define constants for plugin basenam.
if (!defined('BIZREVIEW_BASENAME'))
    define('BIZREVIEW_BASENAME', plugin_basename(__FILE__));


// load text domain from plugin folder

// Plugin settings in plugin list
add_filter('plugin_action_links_' . plugin_basename(__FILE__), 'bizreviewFree_settings_link');

function bizreviewFree_settings_link(array $links)
{
    $url = get_admin_url() . "admin.php?page=bizreview-setting-admin";
    $settings_link = '<a href="' . esc_url($url) . '">' . esc_html__('Settings', 'bizreview') . '</a>';
    $links[] = $settings_link;
    return $links;
}

// Pro version link
add_filter('plugin_action_links_' . plugin_basename(__FILE__), 'bizreview_pro_link');
function bizreview_pro_link(array $links)
{
    $url = BIZREVIEW_PRO_URL;
    $settings_link = '<a target="_blank" rel="noopener" style="color: #35b747; font-weight: 700;" href="' . esc_url($url) . '">' . esc_html__('Go Pro!', 'bizreview') . '</a>';
    $links[] = $settings_link;
    return $links;
}
add_action('after_setup_theme', 'bizreview_includes');
function bizreview_includes() {
// Settings, defaults and the upgrade routine.
require_once BIZREVIEW_DIR_PATH . 'inc/settings.php';

// Script enqueue class include
require_once BIZREVIEW_DIR_PATH . 'inc/class-enqueue.php';

// Admin app and its REST endpoints.
require_once BIZREVIEW_DIR_PATH . 'src/autoload.php';
new ThemeAtelier\BizReview\Admin\Admin();
require_once BIZREVIEW_DIR_PATH . 'inc/google-review/google-api-config.php';
require_once BIZREVIEW_DIR_PATH . 'inc/functions.php';


// google review template
require_once BIZREVIEW_GF_DIR_PATH . 'class-google-review-templates.php';
require_once BIZREVIEW_GF_DIR_PATH . 'class-bizreview-modern-layout.php';

// Saved widgets, sources and the review index.
ThemeAtelier\BizReview\Core\Plugin::init();

// View Shortcode
require_once BIZREVIEW_DIR_PATH . 'view/google-shortcode.php';
require_once BIZREVIEW_DIR_PATH . 'view/widgets/widget-google-review.php';
require_once BIZREVIEW_DIR_PATH . 'view/blocks/blocks.php';
require_once BIZREVIEW_DIR_PATH . 'view/elementor-widgets/elementor-widget.php';

// Offer Banner. Several ThemeAtelier plugins ship this class; only one copy is
// loaded and only one banner is shown, by the first plugin with a live offer.
if ( ! defined( 'THEMEATELIER_OFFER_BANNER_LOADED' ) ) {
    if ( ! class_exists( 'ThemeAtelier_Offer_Banner' ) ) {
        require_once BIZREVIEW_DIR_PATH . 'Helpers/ThemeAtelier_Offer_Banner.php';
    }
    if ( ThemeAtelier_Offer_Banner::get_active_offers() ) {
        define( 'THEMEATELIER_OFFER_BANNER_LOADED', true );
        ThemeAtelier_Offer_Banner::instance();
    }
}
}

// The background jobs belong to an active plugin only. Data is kept.
register_deactivation_hook(__FILE__, 'bizreview_deactivate');
function bizreview_deactivate()
{
    wp_clear_scheduled_hook('bizreview_index_batch');
    wp_clear_scheduled_hook('bizreview_index_weekly');
}

/**
 * Remove the options and cron event left behind by the usage-tracking SDK
 * (Appsero) that earlier versions of this plugin bundled. Runs only while
 * leftover data still exists.
 *
 * @return void
 */
function bizreview_remove_legacy_tracking_data()
{
    $slug     = 'bizreview';
    $suffixes = array('_allow_tracking', '_tracking_notice', '_tracking_last_send', '_tracking_skipped');
    $found    = (bool) wp_next_scheduled($slug . '_tracker_send_event');
    foreach ($suffixes as $suffix) {
        if (false !== get_option($slug . $suffix)) {
            delete_option($slug . $suffix);
            $found = true;
        }
    }
    if ($found) {
        wp_clear_scheduled_hook($slug . '_tracker_send_event');
    }
}
add_action('admin_init', 'bizreview_remove_legacy_tracking_data');
