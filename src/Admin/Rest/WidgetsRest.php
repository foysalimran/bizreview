<?php
/**
 * REST: saved widgets, their editor and previews.
 *
 * @package BizReview
 */

namespace ThemeAtelier\BizReview\Admin\Rest;

use ThemeAtelier\BizReview\Admin\Frame;
use ThemeAtelier\BizReview\Admin\Schema\SchemaRegistry;
use ThemeAtelier\BizReview\Core\ReviewIndex;
use ThemeAtelier\BizReview\Core\SourceStore;
use ThemeAtelier\BizReview\Core\WidgetStore;
use ThemeAtelier\BizReview\Frontend\Renderer;
use ThemeAtelier\BizReview\Frontend\WidgetSettings;
use ThemeAtelier\BizReview\Sources\Registry;
use ThemeAtelier\BizReview\Sources\Sample;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Widget endpoints.
 */
class WidgetsRest extends AbstractRestController {

	/**
	 * Routes.
	 *
	 * @return void
	 */
	public function register_routes() {
		$record = array(
			'title'    => array(
				'type'              => 'string',
				'default'           => '',
				'sanitize_callback' => 'sanitize_text_field',
			),
			'settings' => array(
				'type'     => 'object',
				'required' => true,
			),
		);
		$this->route( '/widgets', 'GET', 'index' );
		$this->route( '/widgets', 'POST', 'save', $record );
		$this->route( '/widgets/(?P<id>\d+)', 'GET', 'get' );
		$this->route( '/widgets/(?P<id>\d+)', 'POST', 'save', $record );
		$this->route( '/widgets/(?P<id>\d+)', 'DELETE', 'delete' );
		$this->route( '/widgets/(?P<id>\d+)/duplicate', 'POST', 'duplicate' );
		$this->route( '/widgets/(?P<id>\d+)/page', 'POST', 'page' );
		$this->route( '/widgets/editor', 'GET', 'editor' );
		$this->route( '/widgets/preview', 'POST', 'preview', array( 'settings' => $record['settings'] ) );
		$this->route(
			'/widgets/from-shortcode',
			'POST',
			'from_shortcode',
			array(
				'tag'  => array(
					'type'     => 'string',
					'required' => true,
				),
				'atts' => array(
					'type'    => 'object',
					'default' => array(),
				),
			)
		);
	}

	/**
	 * List.
	 *
	 * @return array
	 */
	public function index() {
		$usage   = WidgetStore::usage();
		$layouts = WidgetSettings::layouts();
		$items   = array();
		foreach ( WidgetStore::titles() as $id => $title ) {
			$settings = WidgetStore::settings( $id );
			$source   = SourceStore::get( $settings['source'] );
			$items[]  = array(
				'id'     => $id,
				'title'  => $title,
				'layout' => 'inline' === $settings['placement'] ? $layouts[ $settings['layout'] ] : WidgetSettings::placements()[ $settings['placement'] ],
				'everywhere' => 'inline' !== $settings['placement'],
				'source' => $source ? self::source_name( $source ) : '',
				'date'   => get_the_modified_date( '', $id ),
				'usage'  => isset( $usage[ $id ] ) ? $usage[ $id ] : array(),
			);
		}
		return array( 'items' => $items );
	}

	/**
	 * Name of a source: the label the user gave, else its account.
	 *
	 * @param array $source Source.
	 * @return string
	 */
	public static function source_name( array $source ) {
		$label = Registry::get( $source['provider'] )->label();
		if ( '' === $source['account'] ) {
			return $label;
		}
		return $label . ': ' . ( '' !== $source['name'] ? $source['name'] : $source['account'] );
	}

	/**
	 * What the editor needs: fields, defaults and sources.
	 *
	 * @return array
	 */
	public function editor() {
		$sources = array();
		foreach ( SourceStore::all() as $source ) {
			$sources[] = array(
				'id'       => (string) $source['id'],
				'provider' => $source['provider'],
				'name'     => self::source_name( $source ),
				'rules'    => Registry::get( $source['provider'] )->rules(),
			);
		}
		return array(
			'fields'   => SchemaRegistry::client_fields( WidgetSettings::fields() ),
			'defaults' => WidgetSettings::defaults(),
			'sources'  => $sources,
		);
	}

	/**
	 * Preview of unsaved settings. Without a source, or while the source has
	 * no reviews yet, made-up reviews show the design.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return array
	 */
	public function preview( $request ) {
		ReviewIndex::batch();
		$settings = WidgetSettings::sanitize( $request->get_param( 'settings' ) );
		$note     = '';
		$data     = '' === $settings['source'] ? null : Registry::fetch( $settings );
		if ( is_wp_error( $data ) ) {
			$note = $data->get_error_message();
		} elseif ( null !== $data && ! $data['reviews'] && ! $data['business']['count'] ) {
			$note = __( 'This platform has no reviews yet.', 'bizreview' );
		} elseif ( null === $data ) {
			$note = __( 'Choose a platform to see your own reviews.', 'bizreview' );
		}
		if ( '' !== $note ) {
			$data = Sample::data( (int) $settings['limit'] );
		}
		$frame = Frame::capture(
			static function () use ( $settings, $data ) {
				return Renderer::render( $settings, $data );
			}
		);
		return array(
			'html'   => Frame::page( $frame['html'], $frame['head'], $frame['foot'] ),
			'sample' => '' !== $note,
			'note'   => $note,
		);
	}

	/**
	 * One widget for the editor.
	 *
	 * @param int $id Widget ID.
	 * @return array|\WP_Error
	 */
	private function record( $id ) {
		$settings = WidgetStore::settings( $id );
		if ( null === $settings ) {
			return $this->fail( __( 'This widget does not exist any more.', 'bizreview' ), 404 );
		}
		return array(
			'id'       => $id,
			'title'    => get_post( $id )->post_title,
			'settings' => $settings,
		);
	}

	/**
	 * GET one.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return array|\WP_Error
	 */
	public function get( $request ) {
		return $this->record( (int) $request->get_param( 'id' ) );
	}

	/**
	 * Create or change.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return array|\WP_Error
	 */
	public function save( $request ) {
		$id = (int) $request->get_param( 'id' );
		if ( $id && null === WidgetStore::settings( $id ) ) {
			return $this->record( $id );
		}
		$id = WidgetStore::save( $id, $request->get_param( 'title' ), (array) $request->get_param( 'settings' ) );
		return is_wp_error( $id ) ? $this->fail( $id->get_error_message() ) : $this->record( $id );
	}

	/**
	 * Make a draft page that shows the widget.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return array|\WP_Error
	 */
	public function page( $request ) {
		$widget = $this->record( (int) $request->get_param( 'id' ) );
		if ( is_wp_error( $widget ) ) {
			return $widget;
		}
		return $this->draft_page( __( 'Reviews', 'bizreview' ), 'bizreview/widget', $widget['id'] );
	}

	/**
	 * Copy.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return array|\WP_Error
	 */
	public function duplicate( $request ) {
		$widget = $this->record( (int) $request->get_param( 'id' ) );
		if ( is_wp_error( $widget ) ) {
			return $widget;
		}
		/* translators: %s: widget name. */
		$id = WidgetStore::save( 0, sprintf( __( '%s (copy)', 'bizreview' ), $widget['title'] ), $widget['settings'] );
		return is_wp_error( $id ) ? $this->fail( $id->get_error_message() ) : $this->record( $id );
	}

	/**
	 * Delete for good. The app asks first and lists the pages that use it.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return array|\WP_Error
	 */
	public function delete( $request ) {
		$id     = (int) $request->get_param( 'id' );
		$widget = $this->record( $id );
		if ( is_wp_error( $widget ) ) {
			return $widget;
		}
		wp_delete_post( $id, true );
		return array( 'deleted' => true );
	}

	/**
	 * Make a widget from a classic shortcode. The shortcode keeps working.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return array|\WP_Error
	 */
	public function from_shortcode( $request ) {
		$tag  = $request->get_param( 'tag' );
		$atts = map_deep( (array) $request->get_param( 'atts' ), 'sanitize_text_field' );
		$get  = static function ( $name, $fallback = '' ) use ( $atts ) {
			return isset( $atts[ $name ] ) && is_string( $atts[ $name ] ) && '' !== $atts[ $name ] ? $atts[ $name ] : $fallback;
		};

		if ( 'bizr_google_place' === $tag ) {
			$place  = $get( 'place_id', (string) bizreview_get_option( 'gplaceid' ) );
			$source = '' !== $place ? (string) SourceStore::add( 'google', $place ) : '';
			$title  = __( 'Google reviews', 'bizreview' );
		} elseif ( 'bizr_custom_reviews' === $tag ) {
			$source = 'own';
			$title  = __( 'Customer reviews', 'bizreview' );
		} else {
			return $this->fail( __( 'This shortcode cannot be turned into a widget yet.', 'bizreview' ) );
		}

		// The numbered layouts have no exact counterpart: keep their kind.
		$style  = $get( 'style', '1' );
		$number = (int) $style;
		$layout = in_array( $style, array( 'grid', 'slider', 'list', 'masonry', 'badge' ), true ) ? $style : ( 8 === $number ? 'masonry' : ( $number >= 9 ? 'slider' : 'grid' ) );
		$limit  = (int) $get( 'max_rows', '5' );
		$values = array(
			'source'       => $source,
			'layout'       => $layout,
			'limit'        => $limit < 1 ? 50 : $limit,
			'min_rating'   => $get( 'min_rating', '1' ),
			'sort'         => $get( 'sort', 'default' ),
			'hide_empty'   => 'yes' === $get( 'hide_empty' ) ? '1' : '',
			'show_summary' => 'bizr_google_place' === $tag && 'hide' !== $get( 'place_info', 'show' ) ? '1' : '',
			'write_review' => 'hide' !== $get( 'write_review', 'show' ) ? '1' : '',
			'date'         => 'hide' !== $get( 'show_date', 'show' ) ? 'relative' : 'none',
			'columns'      => $get( 'columns', '3' ),
			'lines'        => $get( 'lines', '5' ),
			'autoplay'     => 'yes' === $get( 'autoplay' ) ? '1' : '',
			'accent_color' => $get( 'accent_color' ),
			'card_color'   => $get( 'card_color' ),
			'text_color'   => $get( 'text_color' ),
			'bg_color'     => $get( 'bg_color' ),
			'radius'       => $get( 'radius', '14' ),
			'padding'      => $get( 'padding_top', '50' ),
		);
		$term   = '' !== $get( 'cat' ) ? get_term_by( 'slug', $get( 'cat' ), \ThemeAtelier\BizReview\Core\OwnReviews::TAXONOMY ) : false;
		if ( $term ) {
			$values['category'] = (string) $term->term_id;
		}
		$id = WidgetStore::save( 0, $title, $values );
		return is_wp_error( $id ) ? $this->fail( $id->get_error_message() ) : $this->record( $id );
	}
}
