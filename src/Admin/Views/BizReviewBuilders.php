<?php
/**
 * The shortcodes the Shortcode Builder offers.
 *
 * @package BizReview
 */

namespace ThemeAtelier\BizReview\Admin\Views;

use ThemeAtelier\BizReview\Admin\Views\Builder\GoogleReviews;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Builder list.
 */
class BizReviewBuilders {

	/**
	 * All builders: tag, title, description, fields, ready, setup, note.
	 *
	 * @return array
	 */
	public static function all() {
		return array( GoogleReviews::config() );
	}
}
