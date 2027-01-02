<?php
/**
 * The providers of this edition.
 *
 * @package BizReview
 */

namespace ThemeAtelier\BizReview\Sources;

use ThemeAtelier\BizReview\Core\SourceStore;
use ThemeAtelier\BizReview\Edition\Edition;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Provider list and the way from a widget to its reviews.
 */
class Registry {

	/**
	 * Providers by id.
	 *
	 * @return Provider[]
	 */
	public static function all() {
		static $all = null;
		if ( null === $all ) {
			$all = array(
				'google'           => new GooglePlaces(),
				'own'              => new Own(),
				'woocommerce'      => new WooCommerce(),
				'wordpress'        => new WordPressOrg(),
				GoogleBusiness::ID => new GoogleBusiness(),
			) + Edition::providers();
		}
		return $all;
	}

	/**
	 * One provider.
	 *
	 * @param string $id Provider id.
	 * @return Provider|null
	 */
	public static function get( $id ) {
		$all = self::all();
		return isset( $all[ $id ] ) ? $all[ $id ] : null;
	}

	/**
	 * Business and reviews of the source a widget uses.
	 *
	 * @param array $settings Widget settings.
	 * @return array|\WP_Error { provider, rules, business, reviews }
	 */
	public static function fetch( array $settings ) {
		$combined = Edition::combine( $settings );
		return null === $combined ? self::single( $settings ) : $combined;
	}

	/**
	 * Business and reviews of one source.
	 *
	 * @param array $settings Widget settings.
	 * @return array|\WP_Error { provider, rules, business, reviews }
	 */
	public static function single( array $settings ) {
		$source = SourceStore::get( $settings['source'] );
		if ( ! $source && SourceStore::exists( $settings['source'] ) ) {
			return new \WP_Error( 'bizreview_source', __( 'The review source of this widget needs BizReview Pro.', 'bizreview' ) );
		}
		if ( ! $source ) {
			return new \WP_Error( 'bizreview_source', __( 'The review source of this widget does not exist any more. Choose another one in the widget editor.', 'bizreview' ) );
		}
		$provider = self::get( $source['provider'] );
		$data     = $provider->fetch( $source, $settings );
		if ( is_wp_error( $data ) ) {
			return $data;
		}
		$data['provider'] = $source['provider'];
		$data['rules']    = $provider->rules();
		return $data;
	}
}
