<?php
/**
 * Output of a shortcode or widget as a page of its own, with the styles and
 * scripts visitors get. The app shows it in a frame.
 *
 * @package BizReview
 */

namespace ThemeAtelier\BizReview\Admin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Preview frames.
 */
class Frame {

	/**
	 * Run a callback and collect the assets it enqueues.
	 *
	 * @param callable $callback Returns HTML or a list of HTML strings.
	 * @return array { html, head, foot }
	 */
	public static function capture( $callback ) {
		$styles  = wp_styles()->queue;
		$scripts = wp_scripts()->queue;
		$html    = $callback();
		$styles  = array_diff( wp_styles()->queue, $styles );
		$scripts = array_diff( wp_scripts()->queue, $scripts );

		ob_start();
		if ( $styles ) {
			wp_print_styles( $styles );
		}
		$head = ob_get_clean();
		ob_start();
		if ( $scripts ) {
			wp_print_scripts( $scripts );
		}
		return array(
			'html' => $html,
			'head' => $head,
			'foot' => ob_get_clean(),
		);
	}

	/**
	 * A complete page.
	 *
	 * @param string $html Content.
	 * @param string $head Styles.
	 * @param string $foot Scripts.
	 * @return string
	 */
	public static function page( $html, $head, $foot ) {
		if ( '' === trim( $html ) ) {
			$html = '<p style="padding:16px;margin:0">' . esc_html__( 'There is nothing to show with these options.', 'bizreview' ) . '</p>';
		}
		return '<!doctype html><html lang="' . esc_attr( get_bloginfo( 'language' ) ) . '"' . ( is_rtl() ? ' dir="rtl"' : '' ) . '><head><meta charset="utf-8"><meta name="viewport" content="width=device-width"><base target="_blank">'
			. '<style>body{margin:0;display:flow-root;font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif;font-size:16px;line-height:1.5}</style>'
			. $head . '</head><body>' . $html . $foot . '</body></html>';
	}
}
