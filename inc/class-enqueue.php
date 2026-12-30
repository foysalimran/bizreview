<?php
/**
 * Asset loading.
 *
 * Up to 1.5 every stylesheet and script (Font Awesome, a 5 MB icon font,
 * Owl Carousel, Isotope and jQuery) was loaded on every page of the site.
 * Assets are now registered once and enqueued only where reviews are shown:
 *
 * - in <head> when the current post contains the shortcode or block, or the
 *   sidebar widget is active (no flash of unstyled content);
 * - otherwise at render time, which WordPress prints in the footer
 *   (page builders, template parts, do_shortcode() calls).
 *
 * Only the files the chosen layout needs are loaded. Set the
 * "bizreview_load_assets_everywhere" filter to true to restore the old
 * behaviour.
 *
 * @package BizReview
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'Bizreview_Enqueue' ) ) {

	class Bizreview_Enqueue {

		public function __construct( $args = array() ) {
			add_action( 'wp_enqueue_scripts', array( $this, 'register_frontend_assets' ), 5 );
			add_action( 'wp_enqueue_scripts', array( $this, 'frontend_enqueue_scripts' ) );
			add_action( 'admin_enqueue_scripts', array( $this, 'admin_enqueue_scripts' ) );
		}

		/**
		 * Register every frontend asset. Handles are unchanged from 1.x so
		 * themes that dequeue them keep working.
		 */
		public function register_frontend_assets() {
			bizreview_register_frontend_assets();
		}

		/**
		 * Enqueue in <head> what the current request is known to need.
		 */
		public function frontend_enqueue_scripts() {
			if ( apply_filters( 'bizreview_load_assets_everywhere', false ) ) {
				foreach ( array( '1', '8', '9', 'grid' ) as $style ) {
					bizreview_enqueue_style_assets( $style );
				}
				return;
			}

			foreach ( $this->styles_in_current_content() as $style ) {
				bizreview_enqueue_style_assets( $style );
			}

			if ( is_active_widget( false, false, 'bizreview_google_widget', true ) ) {
				bizreview_enqueue_style_assets( 'widget' );
			}
		}

		/**
		 * Styles used by shortcodes and blocks in the queried post.
		 *
		 * @return string[]
		 */
		private function styles_in_current_content() {
			$post = is_singular() ? get_queried_object() : null;
			if ( ! $post instanceof WP_Post ) {
				return array();
			}
			$content = $post->post_content;
			$styles  = array();

			if ( has_shortcode( $content, 'bizr_google_place' )
				&& preg_match_all( '/' . get_shortcode_regex( array( 'bizr_google_place' ) ) . '/s', $content, $matches ) ) {
				foreach ( $matches[3] as $raw ) {
					$atts     = shortcode_parse_atts( $raw );
					$styles[] = ( is_array( $atts ) && isset( $atts['style'] ) ) ? (string) $atts['style'] : '1';
				}
			}

			if ( function_exists( 'has_block' ) && has_block( 'bizreview/google-reviews', $post ) ) {
				foreach ( parse_blocks( $content ) as $block ) {
					$this->collect_block_styles( $block, $styles );
				}
			}

			return array_unique( $styles );
		}

		/**
		 * Walk nested blocks collecting BizReview layout styles.
		 *
		 * @param array    $block  Parsed block.
		 * @param string[] $styles Collected styles.
		 */
		private function collect_block_styles( $block, &$styles ) {
			if ( 'bizreview/google-reviews' === $block['blockName'] ) {
				$styles[] = isset( $block['attrs']['template'] ) ? (string) $block['attrs']['template'] : 'grid';
			}
			if ( ! empty( $block['innerBlocks'] ) ) {
				foreach ( $block['innerBlocks'] as $inner ) {
					$this->collect_block_styles( $inner, $styles );
				}
			}
		}

		/**
		 * Admin assets, only on the BizReview settings page.
		 *
		 * @param string $hook Current admin page hook.
		 */
		public function admin_enqueue_scripts( $hook ) {
			// "Upgrade to Pro" menu label, shown on every admin page.
			wp_register_style( 'bizreview-menu', false, array(), BIZREVIEW_VERSION );
			wp_enqueue_style( 'bizreview-menu' );
			wp_add_inline_style( 'bizreview-menu', '.bizreview-get-pro-text{font-weight:700;color:#27ae60}' );

			if ( 'toplevel_page_bizreview-setting-admin' !== $hook ) {
				return;
			}

			wp_enqueue_style( 'bizreview-admin', BIZREVIEW_DIR_URL . 'admin/assets/css/bizreview-admin.css', array(), BIZREVIEW_VERSION );
			wp_enqueue_script( 'bizreview-admin', BIZREVIEW_DIR_URL . 'admin/assets/js/bizreview-admin.js', array(), BIZREVIEW_VERSION, true );
			wp_localize_script(
				'bizreview-admin',
				'bizreviewAdmin',
				array(
					'ajaxUrl' => admin_url( 'admin-ajax.php' ),
					'nonce'   => wp_create_nonce( 'bizreview_admin' ),
					'i18n'    => array(
						'copied'  => __( 'Copied!', 'bizreview' ),
						'copy'    => __( 'Copy', 'bizreview' ),
						'testing' => __( 'Testing…', 'bizreview' ),
						'loading' => __( 'Loading preview…', 'bizreview' ),
						'failed'  => __( 'Request failed. Please try again.', 'bizreview' ),
					),
				)
			);

			// The live preview renders real frontend markup on this page.
			bizreview_register_frontend_assets();
			foreach ( array( '1', '8', '9', 'grid' ) as $style ) {
				bizreview_enqueue_style_assets( $style );
			}
		}
	}

	$bizreview_enqueue = new Bizreview_Enqueue();
}

/**
 * Register all frontend styles and scripts (idempotent).
 *
 * @return void
 */
function bizreview_register_frontend_assets() {
	if ( wp_style_is( 'bizreview-modern', 'registered' ) ) {
		return;
	}
	$url = BIZREVIEW_DIR_URL . 'assets/';
	$ver = BIZREVIEW_VERSION;

	// Modern layouts: one small stylesheet and a dependency-free script.
	wp_register_style( 'bizreview-modern', $url . 'css/bizreview.css', array(), $ver );
	wp_register_script( 'bizreview-modern', $url . 'js/bizreview.js', array(), $ver, true );

	// Classic styles 1–14.
	wp_register_style( 'fontawesome-all', $url . 'fontawesome/all.min.css', array(), '5.9.0' );
	wp_register_style( 'bizreview-bt-grid', $url . 'css/bt-grid.css', array(), $ver );
	wp_register_style( 'owl-carousel', $url . 'css/owl.carousel.min.css', array(), '2.2.1' );
	wp_register_style( 'owl-default', $url . 'css/owl.theme.default.min.css', array( 'owl-carousel' ), '2.2.1' );
	wp_register_style( 'bizreview-main', $url . 'css/main.css', array( 'bizreview-bt-grid', 'fontawesome-all' ), $ver );
	wp_register_script( 'isotope-pkgd', $url . 'js/isotope.pkgd.min.js', array( 'jquery' ), '3.0.6', true );
	wp_register_script( 'owl-carousel', $url . 'js/owl.carousel.min.js', array( 'jquery' ), '2.2.1', true );
	wp_register_script( 'main-script', $url . 'js/main.js', array( 'jquery' ), $ver, true );
}

/**
 * Enqueue the assets one layout needs.
 *
 * @param string $style Layout: modern name, classic number 1–14, or "widget".
 * @return void
 */
function bizreview_enqueue_style_assets( $style ) {
	bizreview_register_frontend_assets();
	$style = (string) $style;

	if ( bizreview_is_modern_style( $style ) ) {
		wp_enqueue_style( 'bizreview-modern' );
		if ( 'badge' !== $style ) {
			wp_enqueue_script( 'bizreview-modern' );
		}
		return;
	}

	wp_enqueue_style( 'bizreview-main' );
	if ( 'widget' === $style ) {
		return;
	}
	wp_enqueue_script( 'main-script' );

	$number = absint( $style );
	if ( 8 === $number ) {
		wp_enqueue_script( 'isotope-pkgd' );
	} elseif ( $number >= 9 && $number <= 14 ) {
		wp_enqueue_style( 'owl-default' );
		wp_enqueue_script( 'owl-carousel' );
	}
}
