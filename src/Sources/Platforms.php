<?php
/**
 * Every platform BizReview knows: name, group, color of its mark and scale.
 *
 * The mark is a colored tile with the platform's initial, drawn here, so no
 * trademarked logo files are shipped.
 *
 * @package BizReview
 */

namespace ThemeAtelier\BizReview\Sources;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Platform catalogue.
 */
class Platforms {

	/**
	 * Platforms by id. "scale" is the highest rating the platform gives.
	 *
	 * @return array[] name, group, color, letter, scale.
	 */
	public static function all() {
		static $all = null;
		if ( null !== $all ) {
			return $all;
		}
		$lists = array(
			'main'     => array(
				'google'     => array( 'Google', '#4285f4' ),
				'facebook'   => array( 'Facebook', '#0866ff', 'f' ),
				'trustpilot' => array( 'Trustpilot', '#00b67a' ),
				'yelp'       => array( 'Yelp', '#d32323' ),
				'bbb'        => array( 'Better Business Bureau', '#005a78' ),
				'feefo'      => array( 'Feefo', '#22222a' ),
				'reviewsio'  => array( 'REVIEWS.io', '#0e1311' ),
				'sitejabber' => array( 'Sitejabber', '#d9480f' ),
				'yell'       => array( 'Yell', '#7a6a00' ),
			),
			'travel'   => array(
				'airbnb'       => array( 'Airbnb', '#e31c5f' ),
				'booking'      => array( 'Booking.com', '#003b95', 'B.', 10 ),
				'tripadvisor'  => array( 'Tripadvisor', '#00704a' ),
				'expedia'      => array( 'Expedia', '#1d3a8a', 'E', 10 ),
				'hotels'       => array( 'Hotels.com', '#c8102e', 'H', 10 ),
				'vrbo'         => array( 'Vrbo', '#1668e3', 'V', 10 ),
				'agoda'        => array( 'Agoda', '#5a3fc0', 'a', 10 ),
				'hostelworld'  => array( 'Hostelworld', '#d3500c', 'H', 10 ),
				'getyourguide' => array( 'GetYourGuide', '#c2410c' ),
				'viator'       => array( 'Viator', '#186b6d' ),
			),
			'food'     => array(
				'opentable'  => array( 'OpenTable', '#da3743' ),
				'thefork'    => array( 'TheFork', '#00665c', 'T', 10 ),
				'foursquare' => array( 'Foursquare', '#d8316b', 'F', 10 ),
				'ubereats'   => array( 'Uber Eats', '#04752c' ),
				'doordash'   => array( 'DoorDash', '#d92600' ),
				'deliveroo'  => array( 'Deliveroo', '#007a75' ),
			),
			'shop'     => array(
				'woocommerce' => array( 'WooCommerce', '#7f54b3' ),
				'etsy'        => array( 'Etsy', '#c2410c' ),
				'judgeme'     => array( 'Judge.me', '#207e6d', 'J' ),
				'amazon'      => array( 'Amazon', '#232f3e', 'a' ),
				'ebay'        => array( 'eBay', '#0064d2', 'e' ),
				'aliexpress'  => array( 'AliExpress', '#d32f0e' ),
				'shopify'     => array( 'Shopify', '#4c7a1f' ),
				'walmart'     => array( 'Walmart', '#0053e2' ),
			),
			'software' => array(
				'wordpress'   => array( 'WordPress.org', '#3858e9' ),
				'appstore'    => array( 'App Store', '#0a66d6' ),
				'googleplay'  => array( 'Google Play', '#01704f' ),
				'g2'          => array( 'G2', '#d63c26', 'G2' ),
				'capterra'    => array( 'Capterra', '#044d80' ),
				'getapp'      => array( 'GetApp', '#00629b' ),
				'producthunt' => array( 'Product Hunt', '#c9421f' ),
			),
			'local'    => array(
				'houzz'       => array( 'Houzz', '#2f7a12' ),
				'angi'        => array( 'Angi', '#c73a35' ),
				'thumbtack'   => array( 'Thumbtack', '#007a9c' ),
				'checkatrade' => array( 'Checkatrade', '#040154', 'C', 10 ),
				'zillow'      => array( 'Zillow', '#006aff' ),
				'realtor'     => array( 'Realtor.com', '#c8102e' ),
				'cars'        => array( 'Cars.com', '#532380' ),
				'dealerrater' => array( 'DealerRater', '#1a5dab' ),
				'theknot'     => array( 'The Knot', '#c4316f' ),
				'weddingwire' => array( 'WeddingWire', '#0a7285' ),
			),
			'people'   => array(
				'healthgrades' => array( 'Healthgrades', '#1c4a9e' ),
				'zocdoc'       => array( 'Zocdoc', '#7a6400' ),
				'ratemds'      => array( 'RateMDs', '#1d6f8f' ),
				'avvo'         => array( 'Avvo', '#00527f' ),
				'glassdoor'    => array( 'Glassdoor', '#0a7a3c' ),
				'indeed'       => array( 'Indeed', '#2557a7' ),
				'udemy'        => array( 'Udemy', '#8710d8' ),
				'upwork'       => array( 'Upwork', '#247a00' ),
				'fiverr'       => array( 'Fiverr', '#10754a' ),
			),
		);
		$all   = array();
		foreach ( $lists as $group => $platforms ) {
			foreach ( $platforms as $id => $p ) {
				$all[ $id ] = array(
					'name'   => $p[0],
					'group'  => $group,
					'color'  => $p[1],
					'letter' => isset( $p[2] ) ? $p[2] : $p[0][0],
					'scale'  => isset( $p[3] ) ? $p[3] : 5,
				);
			}
		}
		return $all;
	}

	/**
	 * Names of the groups, in the order they are shown.
	 *
	 * @return array
	 */
	public static function groups() {
		return array(
			'main'     => __( 'Business', 'bizreview' ),
			'travel'   => __( 'Travel', 'bizreview' ),
			'food'     => __( 'Food', 'bizreview' ),
			'shop'     => __( 'Shops', 'bizreview' ),
			'software' => __( 'Software', 'bizreview' ),
			'local'    => __( 'Home and local', 'bizreview' ),
			'people'   => __( 'Health and work', 'bizreview' ),
		);
	}

	/**
	 * Name of a platform.
	 *
	 * @param string $id Platform id.
	 * @return string Empty when unknown.
	 */
	public static function name( $id ) {
		$all = self::all();
		return isset( $all[ $id ] ) ? $all[ $id ]['name'] : '';
	}

	/**
	 * Highest rating of a platform.
	 *
	 * @param string $id Platform id.
	 * @return int 5 or 10.
	 */
	public static function scale( $id ) {
		$all = self::all();
		return isset( $all[ $id ] ) ? $all[ $id ]['scale'] : 5;
	}

	/**
	 * The mark of a platform.
	 *
	 * @param string $id   Platform id.
	 * @param int    $size Size in pixels.
	 * @return string Escaped HTML, empty when unknown.
	 */
	public static function mark( $id, $size ) {
		$all = self::all();
		if ( ! isset( $all[ $id ] ) ) {
			return '';
		}
		$letter = $all[ $id ]['letter'];
		return sprintf(
			'<svg class="bizr-mark" width="%1$d" height="%1$d" viewBox="0 0 24 24" role="img" aria-label="%2$s" focusable="false"><rect width="24" height="24" rx="6" fill="%3$s"/><text x="12" y="17" fill="#fff" font-family="Arial,Helvetica,sans-serif" font-weight="700" font-size="%4$d" text-anchor="middle">%5$s</text></svg>',
			(int) $size,
			esc_attr( $all[ $id ]['name'] ),
			esc_attr( $all[ $id ]['color'] ),
			strlen( $letter ) > 1 ? 11 : 14,
			esc_html( $letter )
		);
	}

	/**
	 * Platform of a provider: "x_etsy" holds imported Etsy reviews, and
	 * Google can be connected in two ways.
	 *
	 * @param string $provider Provider id.
	 * @return string
	 */
	public static function of( $provider ) {
		if ( GoogleBusiness::ID === $provider ) {
			return 'google';
		}
		return 0 === strpos( $provider, 'x_' ) ? substr( $provider, 2 ) : $provider;
	}
}
