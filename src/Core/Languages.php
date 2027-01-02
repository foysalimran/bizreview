<?php
/**
 * The site's own reviews on a site in several languages (WPML, Polylang).
 *
 * A review that is translated is shown in the language of the page. One that
 * is not translated is shown as it was written, so no review gets lost.
 *
 * @package BizReview
 */

namespace ThemeAtelier\BizReview\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Languages.
 */
class Languages {

	/**
	 * Reviews to leave out, because the page has them in its own language.
	 *
	 * @return int[] Post IDs.
	 */
	public static function hidden() {
		static $hidden = array();
		$polylang      = function_exists( 'pll_current_language' );
		if ( ! $polylang && ! defined( 'ICL_SITEPRESS_VERSION' ) ) {
			return array();
		}
		$language = $polylang ? pll_current_language() : apply_filters( 'wpml_current_language', null ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WPML's own filter.
		// Without a language (the admin, "all languages") nothing is left out.
		if ( ! $language || 'all' === $language ) {
			return array();
		}
		if ( ! isset( $hidden[ $language ] ) ) {
			$hidden[ $language ] = $polylang ? self::polylang( $language ) : self::wpml( $language );
		}
		return $hidden[ $language ];
	}

	/**
	 * A category and its translations.
	 *
	 * @param int $id Category, 0 for all.
	 * @return int[] Empty for all.
	 */
	public static function category( $id ) {
		$id = (int) $id;
		if ( ! $id ) {
			return array();
		}
		$ids = array( $id );
		if ( function_exists( 'pll_get_term_translations' ) ) {
			$ids = array_merge( $ids, array_values( (array) pll_get_term_translations( $id ) ) );
		} elseif ( defined( 'ICL_SITEPRESS_VERSION' ) ) {
			foreach ( array_keys( (array) apply_filters( 'wpml_active_languages', array() ) ) as $language ) { // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WPML's own filter.
				$ids[] = apply_filters( 'wpml_object_id', $id, OwnReviews::TAXONOMY, true, $language ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WPML's own filter.
			}
		}
		return array_values( array_unique( array_filter( array_map( 'intval', $ids ) ) ) );
	}

	/**
	 * WPML keeps the translations of a post in one group.
	 *
	 * @param string $language Language of the page.
	 * @return int[]
	 */
	private static function wpml( $language ) {
		global $wpdb;
		$table = $wpdb->prefix . 'icl_translations';
		$type  = 'post_' . OwnReviews::TYPE;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- WPML has no function for many posts at once; asked once per page.
		return array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare( "SELECT o.element_id FROM $table o JOIN $table t ON t.trid = o.trid AND t.element_type = o.element_type AND t.language_code = %s JOIN {$wpdb->posts} p ON p.ID = t.element_id AND p.post_status = 'publish' WHERE o.element_type = %s AND o.language_code <> %s", $language, $type, $language ) ) );
	}

	/**
	 * Polylang keeps the languages as terms.
	 *
	 * @param string $language Language of the page.
	 * @return int[]
	 */
	private static function polylang( $language ) {
		if ( ! function_exists( 'pll_is_translated_post_type' ) || ! pll_is_translated_post_type( OwnReviews::TYPE ) ) {
			return array();
		}
		$ids = get_posts(
			array(
				'post_type'        => OwnReviews::TYPE,
				'post_status'      => 'publish',
				'numberposts'      => -1,
				'fields'           => 'ids',
				'lang'             => '',
				'suppress_filters' => true,
			)
		);
		update_object_term_cache( $ids, OwnReviews::TYPE );
		$hidden = array();
		foreach ( $ids as $id ) {
			$own = pll_get_post_language( $id );
			if ( $own && $own !== $language && in_array( (int) pll_get_post( $id, $language ), $ids, true ) ) {
				$hidden[] = (int) $id;
			}
		}
		return $hidden;
	}
}
