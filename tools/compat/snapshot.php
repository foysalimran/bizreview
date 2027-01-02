<?php
/**
 * Test only: write what every shortcode, block and widget of earlier versions
 * prints, one file each, so two versions can be compared with `diff -r`.
 *
 *   wp eval-file tools/compat/snapshot.php seed        once per site
 *   wp eval-file tools/compat/snapshot.php /tmp/before
 *
 * Needs mock-apis.php. Use a throwaway site: "seed" writes settings and posts.
 *
 * @package BizReview
 */

defined( 'ABSPATH' ) || exit;

$bizreview_target = isset( $args[0] ) ? $args[0] : '';

if ( 'seed' === $bizreview_target ) {
	update_option(
		'bizreview_options',
		array(
			'gookey' => 'demo', 'gplaceid' => 'ChIJdemo', 'api_version' => 'new', 'language' => '', 'cache_hours' => '6', 'trimcharacter' => '100',
			'fbkey' => 'demo', 'pageid' => '1', 'pagename' => 'Olive', 'yelpapikey' => 'demo', 'busid' => 'olive', 'dateformat' => 'none',
		)
	);
	register_post_type( 'bizreview' );
	register_post_type( 'reviewbadges' );
	foreach ( get_posts( array( 'post_type' => array( 'bizreview', 'reviewbadges' ), 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids' ) ) as $bizreview_id ) {
		wp_delete_post( $bizreview_id, true );
	}
	register_taxonomy( 'review_category', 'bizreview' );
	$bizreview_terms = array();
	foreach ( array( 'Google', 'Weddings' ) as $bizreview_name ) {
		$bizreview_term    = wp_insert_term( $bizreview_name, 'review_category' );
		$bizreview_terms[] = is_wp_error( $bizreview_term ) ? 0 : $bizreview_term['term_id'];
	}
	foreach ( array( 'google', 'facebook', 'yelp', 'trustpilot', 'other', 'google', 'other' ) as $i => $bizreview_platform ) {
		$bizreview_id = wp_insert_post( array( 'post_type' => 'bizreview', 'post_status' => 6 === $i ? 'draft' : 'publish', 'post_title' => "Review $i", 'post_date' => "2026-01-0" . ( $i + 1 ) . ' 10:00:00' ) );
		foreach ( array(
			'bizreviewreviewer_name'   => "Customer $i O'Neil",
			'bizreviewreviewe_url'     => $i % 2 ? 'https://example.com/u' : '',
			'bizreviewreview_rating'   => (string) ( 5 - $i % 5 ),
			'bizreviewreviewer_date'   => "2025-0" . ( $i + 1 ) . '-15',
			'bizreviewcontent'         => 3 === $i ? 'Short & sweet.' : str_repeat( "Text of review $i with <b>bold</b> words. ", 6 ),
			'bizreviewreview_platform' => $bizreview_platform,
			'bizreviewplatform_name'   => 'other' === $bizreview_platform ? 'Houzz' : '',
		) as $bizreview_key => $bizreview_value ) {
			update_post_meta( $bizreview_id, $bizreview_key, $bizreview_value );
		}
		wp_set_object_terms( $bizreview_id, $bizreview_terms[ $i % 2 ], 'review_category' );
	}
	foreach ( array( 'google', 'facebook' ) as $bizreview_platform ) {
		$bizreview_id = wp_insert_post( array( 'post_type' => 'reviewbadges', 'post_status' => 'publish', 'post_title' => $bizreview_platform, 'post_date' => '2026-01-01 10:00:00' ) );
		foreach ( array( 'bizreviewbadges_platform' => $bizreview_platform, 'bizreviewplarform_name' => ucfirst( $bizreview_platform ), 'bizreviewratings' => '4.5', 'bizreviewtotal_reviews' => '120', 'bizreviewreviews_url' => 'https://example.com' ) as $bizreview_key => $bizreview_value ) {
			update_post_meta( $bizreview_id, $bizreview_key, $bizreview_value );
		}
	}
	echo "seeded\n";
	return;
}

if ( '' === $bizreview_target ) {
	echo "Give a target folder.\n";
	return;
}
wp_mkdir_p( $bizreview_target );

$bizreview_cases = array();
$bizreview_modern = array( 'grid', 'slider', 'list', 'masonry', 'badge' );
foreach ( array_merge( range( 1, 14 ), $bizreview_modern, array( 'wrong' ) ) as $s ) {
	$bizreview_cases[ "google-$s" ] = "[bizr_google_place style=\"$s\"]";
	if ( shortcode_exists( 'bizr_custom_reviews' ) ) {
		$bizreview_cases[ "custom-$s" ]   = "[bizr_custom_reviews style=\"$s\"]";
		$bizreview_cases[ "facebook-$s" ] = "[bizr_facebook_review style=\"$s\"]";
		$bizreview_cases[ "yelp-$s" ]     = "[bizr_yelp_review style=\"$s\"]";
	}
}
$bizreview_cases += array(
	'google-default' => '[bizr_google_place]',
	'google-options' => '[bizr_google_place style="grid" place_info="hide" max_rows="4" min_rating="3" sort="lowest" hide_empty="yes" columns="2" lines="0" write_review="hide" show_date="hide" accent_color="#123456" card_color="red" text_color="#111" radius="3" padding_top="1" padding_bottom="2" bg_color="transparent"]',
	'google-auto'    => '[bizr_google_place style="slider" autoplay="yes" place_id="ChIJother"]',
	'google-error'   => '[bizr_google_place place_id="ChIJbroken"]',
);
if ( shortcode_exists( 'bizr_custom_reviews' ) ) {
	$bizreview_badge  = get_posts( array( 'post_type' => 'reviewbadges', 'numberposts' => 1, 'fields' => 'ids' ) );
	$bizreview_cases += array(
		'custom-default' => '[bizr_custom_reviews]',
		'custom-options' => '[bizr_custom_reviews style="2" cat="weddings" max_rows="2" min_rating="3" pagination="yes" bg_color="#eee"]',
		'custom-all'     => '[bizr_custom_reviews style="grid" cat="" max_rows="20" columns="2" pagination="yes"]',
		'badge'          => '[biz_badges id="' . ( $bizreview_badge ? $bizreview_badge[0] : 0 ) . '"]',
		'badge-none'     => '[biz_badges]',
		'badge-slider'   => '[biz_badges_slider]',
	);
	foreach ( array( 'vc_custom_reviews', 'vc_google_reviews', 'vc_facebook_reviews', 'vc_yelp_reviews', 'vc_social_badges_slider', 'vc_social_badge' ) as $bizreview_tag ) {
		if ( shortcode_exists( $bizreview_tag ) ) {
			$bizreview_cases[ $bizreview_tag ] = "[$bizreview_tag]";
		}
	}
}

/**
 * Leave out what differs between two runs or versions by design.
 *
 * @param string $html Output.
 * @return string
 */
$bizreview_clean = static function ( $html ) {
	$html = preg_replace( '/\bbizr-\d+\b/', 'bizr-N', $html );
	$html = preg_replace( '/([?&]ver=)[\w.\-]+/', '$1V', $html );
	$html = preg_replace( '/_wpnonce=\w+/', '_wpnonce=N', $html );
	return preg_replace( "/>\s*</", ">\n<", trim( $html ) ) . "\n";
};
$bizreview_errors = array();
set_error_handler(
	static function ( $no, $message, $file, $line ) use ( &$bizreview_errors ) {
		if ( false !== strpos( $file, 'bizreview' ) ) {
			$bizreview_errors[] = "$message in " . basename( $file ) . ":$line";
		}
		return false;
	}
);

foreach ( array( 'visitor' => 0, 'admin' => 1 ) as $bizreview_who => $bizreview_user ) {
	wp_set_current_user( $bizreview_user );
	foreach ( $bizreview_cases as $bizreview_name => $bizreview_code ) {
		if ( 'admin' === $bizreview_who && false === strpos( $bizreview_name, 'error' ) ) {
			continue;
		}
		// Assets each layout asks for are part of the promise.
		wp_styles()->queue  = array();
		wp_scripts()->queue = array();
		$bizreview_html     = $bizreview_clean( do_shortcode( $bizreview_code ) );
		$bizreview_html    .= '<!-- styles: ' . implode( ' ', wp_styles()->queue ) . ' | scripts: ' . implode( ' ', wp_scripts()->queue ) . " -->\n";
		file_put_contents( "$bizreview_target/$bizreview_who-$bizreview_name.html", $bizreview_html ); // phpcs:ignore
	}
}
wp_set_current_user( 0 );

foreach ( array( 'grid', 'slider', '1', 'badge' ) as $s ) {
	$bizreview_block = render_block( array( 'blockName' => 'bizreview/google-reviews', 'attrs' => array( 'template' => $s, 'max_rows' => 3, 'show_date' => false ), 'innerBlocks' => array(), 'innerHTML' => '', 'innerContent' => array() ) );
	file_put_contents( "$bizreview_target/block-$s.html", $bizreview_clean( $bizreview_block ) ); // phpcs:ignore
}

foreach ( array( 'bizreview_google_widget', 'bizreview_custom_widget', 'bizreview_badges_widget' ) as $bizreview_widget ) {
	if ( class_exists( $bizreview_widget ) ) {
		ob_start();
		the_widget( $bizreview_widget, array( 'title' => 'Reviews', 'placeid' => 'ChIJdemo', 'placeinfo' => 'yes', 'maxrows' => 3, 'minrating' => 2, 'cat' => '', 'badges' => '' ) );
		file_put_contents( "$bizreview_target/widget-$bizreview_widget.html", $bizreview_clean( ob_get_clean() ) ); // phpcs:ignore
	}
}
// Elementor widgets, when Elementor is active: defaults, then a modern layout.
if ( class_exists( '\Elementor\Plugin' ) ) {
	foreach ( \Elementor\Plugin::instance()->widgets_manager->get_widget_types() as $bizreview_name => $bizreview_type ) {
		if ( 0 !== strpos( $bizreview_name, 'bizreview-' ) || 'bizreview-widget' === $bizreview_name ) {
			continue;
		}
		foreach ( array( 'default' => array(), 'grid' => array( 'style' => 'grid', 'template' => 'grid', 'review_template' => 'grid' ) ) as $bizreview_set => $bizreview_values ) {
			ob_start();
			\Elementor\Plugin::instance()->elements_manager->create_element_instance( array( 'id' => 'abc1234', 'elType' => 'widget', 'widgetType' => $bizreview_name, 'settings' => $bizreview_values, 'elements' => array() ) )->print_element();
			file_put_contents( "$bizreview_target/elementor-$bizreview_name-$bizreview_set.html", $bizreview_clean( ob_get_clean() ) ); // phpcs:ignore
		}
	}
}
file_put_contents( "$bizreview_target/php-errors.txt", implode( "\n", array_unique( $bizreview_errors ) ) . "\n" ); // phpcs:ignore
echo count( glob( "$bizreview_target/*.html" ) ) . " files, " . count( array_unique( $bizreview_errors ) ) . " PHP messages\n";
