<?php
/**
 * Uninstall BizReview. Data is kept unless "Delete all BizReview data" is on
 * in the settings, and always while BizReview Pro is installed.
 *
 * @package BizReview
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

if ( file_exists( WP_PLUGIN_DIR . '/bizreview-pro/bizreview-pro.php' ) ) {
	return;
}

require_once __DIR__ . '/src/Core/Cleanup.php';
ThemeAtelier\BizReview\Core\Cleanup::unschedule();

if ( is_multisite() ) {
	foreach ( get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	) as $bizreview_site ) {
		switch_to_blog( $bizreview_site );
		ThemeAtelier\BizReview\Core\Cleanup::site();
		restore_current_blog();
	}
} else {
	ThemeAtelier\BizReview\Core\Cleanup::site();
}
