<?php
/**
 * Prints the widgets that are shown on every page: a floating badge, and in
 * Pro popups and bars.
 *
 * @package BizReview
 */

namespace ThemeAtelier\BizReview\Frontend;

use ThemeAtelier\BizReview\Core\SourceStore;
use ThemeAtelier\BizReview\Core\WidgetStore;
use ThemeAtelier\BizReview\Edition\Edition;
use ThemeAtelier\BizReview\Sources\Registry;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Site-wide widgets.
 */
class Sitewide {

	/**
	 * IDs of the site-wide widgets, the last saved first. Kept in an option
	 * so that a page without one costs no query.
	 */
	const OPTION = 'bizreview_sitewide';

	/**
	 * Widgets of the current page.
	 *
	 * @var array[]
	 */
	private static $widgets = array();

	/**
	 * Hook in.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'prepare' ) );
		add_action( 'wp_footer', array( __CLASS__, 'output' ), 5 );
		add_action(
			'before_delete_post',
			static function ( $id ) {
				if ( WidgetStore::TYPE === get_post_type( $id ) ) {
					self::update( $id, false );
				}
			}
		);
	}

	/**
	 * Remember or forget a widget.
	 *
	 * @param int  $id Widget ID.
	 * @param bool $on Whether it is shown site-wide.
	 * @return void
	 */
	public static function update( $id, $on ) {
		$old = array_map( 'intval', (array) get_option( self::OPTION, array() ) );
		$ids = array_values( array_diff( $old, array( (int) $id ) ) );
		if ( $on ) {
			array_unshift( $ids, (int) $id );
		}
		if ( $ids !== $old ) {
			update_option( self::OPTION, $ids );
		}
	}

	/**
	 * Find the widgets of this page and load their styles in the head.
	 *
	 * @return void
	 */
	public static function prepare() {
		$ids     = (array) get_option( self::OPTION, array() );
		$builder = isset( $_GET['elementor-preview'] ) || isset( $_GET['vc_editable'] ) || is_customize_preview(); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only hides the badge.
		if ( ! $ids || $builder || is_embed() ) {
			return;
		}
		$widgets = array();
		foreach ( $ids as $id ) {
			$settings = WidgetStore::settings( (int) $id );
			if ( ! $settings || 'inline' === $settings['placement'] ) {
				continue;
			}
			$source = SourceStore::get( $settings['source'] );
			// Some platforms may not be asked on every page view.
			if ( $source && Registry::get( $source['provider'] )->rules()['sitewide'] ) {
				$widgets[ (int) $id ] = $settings;
			}
		}
		self::$widgets = Edition::sitewide( $widgets );
		foreach ( self::$widgets as $settings ) {
			Assets::enqueue( $settings['layout'] );
			wp_enqueue_script( Assets::HANDLE );
		}
	}

	/**
	 * Print them.
	 *
	 * @return void
	 */
	public static function output() {
		foreach ( self::$widgets as $id => $s ) {
			$data = Registry::fetch( $s );
			// Nothing to show, or an error: administrators see it in the editor.
			if ( is_wp_error( $data ) || ( 'badge' === $s['layout'] ? ! $data['business']['rating'] && empty( $data['parts'] ) : ! $data['reviews'] ) ) {
				continue;
			}
			$attrs = '';
			foreach ( array( 'delay', 'duration', 'pause', 'repeat', 'click' ) as $key ) {
				if ( isset( $s[ $key ] ) ) {
					$attrs .= ' data-' . $key . '="' . esc_attr( $s[ $key ] ) . '"';
				}
			}
			printf(
				'<div class="bizr-float bizr-float--%1$s bizr-float--%2$s%3$s" data-bizr-float="%4$d"%5$s>',
				esc_attr( $s['placement'] ),
				esc_attr( 'bar' === $s['placement'] && isset( $s['bar_edge'] ) ? $s['bar_edge'] : $s['corner'] ),
				$s['hide_phone'] ? ' bizr-float--no-phone' : '',
				(int) $id,
				$attrs // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above.
			);
			echo Renderer::render( $s, $data ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by the renderer.
			if ( $s['closable'] ) {
				echo '<button type="button" class="bizr-float__close" aria-label="' . esc_attr__( 'Close', 'bizreview' ) . '"><svg viewBox="0 0 24 24" width="14" height="14" aria-hidden="true" focusable="false"><path d="M6 6l12 12M18 6L6 18" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"/></svg></button>';
			}
			if ( isset( $s['click'] ) && 'floating' === $s['placement'] && 'panel' === $s['click'] && $data['reviews'] ) {
				$panel = array(
					'layout'    => 'list',
					'placement' => 'inline',
					'padding'   => '0',
				) + $s;
				echo '<dialog class="bizr-panel" aria-label="' . esc_attr__( 'Reviews', 'bizreview' ) . '"><button type="button" class="bizr-panel__close" aria-label="' . esc_attr__( 'Close', 'bizreview' ) . '">×</button>' . Renderer::render( $panel, $data ) . '</dialog>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by the renderer.
				wp_enqueue_script( 'bizreview-modern' );
			}
			echo '</div>';
		}
	}
}
