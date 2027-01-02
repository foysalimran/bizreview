<?php
/**
 * The settings sections, in the order they are shown.
 *
 * @package BizReview
 */

namespace ThemeAtelier\BizReview\Admin\Views;

use ThemeAtelier\BizReview\Admin\Views\Settings\Data;
use ThemeAtelier\BizReview\Admin\Views\Settings\Google;
use ThemeAtelier\BizReview\Admin\Views\Settings\ProSections;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers every section once.
 */
class BizReviewSettings {

	/**
	 * Register.
	 *
	 * @param string $prefix Option name.
	 * @return void
	 */
	public static function register( $prefix ) {
		Google::section( $prefix );
		Data::section( $prefix );
		ProSections::section( $prefix );
	}
}
