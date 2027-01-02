<?php
/**
 * Filters and orders reviews that do not come from the review index.
 *
 * @package BizReview
 */

namespace ThemeAtelier\BizReview\Sources;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Review filter.
 */
class Filter {

	/**
	 * Words of a comma separated list, in lower case.
	 *
	 * @param array  $settings Widget settings.
	 * @param string $id       Setting.
	 * @return string[]
	 */
	public static function words( array $settings, $id ) {
		$words = isset( $settings[ $id ] ) ? explode( ',', self::lower( $settings[ $id ] ) ) : array();
		return array_values( array_filter( array_map( 'trim', $words ), 'strlen' ) );
	}

	/**
	 * Keep the reviews a widget asks for.
	 *
	 * @param array $reviews  Reviews.
	 * @param array $settings Widget settings.
	 * @return array
	 */
	public static function apply( array $reviews, array $settings ) {
		$with    = self::words( $settings, 'words' );
		$without = self::words( $settings, 'block_words' );
		return array_values(
			array_filter(
				$reviews,
				static function ( $review ) use ( $settings, $with, $without ) {
					// "score" stands in where a platform has no stars.
					$rating = isset( $review['score'] ) ? $review['score'] : $review['rating'];
					if ( (int) $settings['min_rating'] > 1 && $rating < (int) $settings['min_rating'] ) {
						return false;
					}
					if ( $settings['hide_empty'] && '' === trim( $review['text'] ) ) {
						return false;
					}
					if ( ! empty( $settings['min_length'] ) && self::length( $review['text'] ) < (int) $settings['min_length'] ) {
						return false;
					}
					$text = self::lower( $review['title'] . ' ' . $review['text'] );
					$has  = static function ( $words ) use ( $text ) {
						foreach ( $words as $word ) {
							if ( false !== strpos( $text, $word ) ) {
								return true;
							}
						}
						return false;
					};
					return ( ! $with || $has( $with ) ) && ! $has( $without );
				}
			)
		);
	}

	/**
	 * Order.
	 *
	 * @param array  $reviews Reviews.
	 * @param string $sort    default|newest|highest|lowest.
	 * @return array
	 */
	public static function sort( array $reviews, $sort ) {
		if ( 'default' === $sort ) {
			return $reviews;
		}
		usort(
			$reviews,
			static function ( $a, $b ) use ( $sort ) {
				if ( 'newest' !== $sort && (float) $a['rating'] !== (float) $b['rating'] ) {
					return 'highest' === $sort ? $b['rating'] <=> $a['rating'] : $a['rating'] <=> $b['rating'];
				}
				return $b['time'] <=> $a['time'];
			}
		);
		return $reviews;
	}

	/**
	 * Pinned reviews before the others, each group in the order it had.
	 *
	 * @param array $reviews Reviews.
	 * @return array
	 */
	public static function pinned_first( array $reviews ) {
		$first = array();
		$rest  = array();
		foreach ( $reviews as $review ) {
			if ( ! empty( $review['pinned'] ) ) {
				$first[] = $review;
			} else {
				$rest[] = $review;
			}
		}
		return array_merge( $first, $rest );
	}

	/**
	 * Number of characters.
	 *
	 * @param string $text Text.
	 * @return int
	 */
	private static function length( $text ) {
		$text = trim( (string) $text );
		return function_exists( 'mb_strlen' ) ? mb_strlen( $text ) : strlen( $text );
	}

	/**
	 * Lower case.
	 *
	 * @param string $text Text.
	 * @return string
	 */
	private static function lower( $text ) {
		return function_exists( 'mb_strtolower' ) ? mb_strtolower( (string) $text ) : strtolower( (string) $text );
	}
}
