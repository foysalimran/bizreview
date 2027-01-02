<?php
/**
 * Starts everything that is shared by BizReview and BizReview Pro and was
 * added with saved widgets.
 *
 * @package BizReview
 */

namespace ThemeAtelier\BizReview\Core;

use ThemeAtelier\BizReview\Collect\Form;
use ThemeAtelier\BizReview\Collect\Requests;
use ThemeAtelier\BizReview\Connect\Service;
use ThemeAtelier\BizReview\Edition\Edition;
use ThemeAtelier\BizReview\Feeds\FeedEmbed;
use ThemeAtelier\BizReview\Feeds\FeedStore;
use ThemeAtelier\BizReview\Feeds\Networks;
use ThemeAtelier\BizReview\Frontend\Assets;
use ThemeAtelier\BizReview\Frontend\Blocks;
use ThemeAtelier\BizReview\Frontend\Embed;
use ThemeAtelier\BizReview\Frontend\Sitewide;
use ThemeAtelier\BizReview\Sources\GoogleBusiness;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Bootstrap.
 */
class Plugin {

	/**
	 * Hook everything in.
	 *
	 * @return void
	 */
	public static function init() {
		OwnReviews::init();
		WidgetStore::init();
		Installer::init();
		SourceStore::init();
		ReviewIndex::init();
		Privacy::init();
		Assets::init();
		Blocks::init();
		Embed::init();
		Sitewide::init();
		Form::init();
		Requests::init();
		Service::init();
		FeedStore::init();
		FeedEmbed::init();
		Networks::init();
		GoogleBusiness::init();
		Edition::init();
	}
}
