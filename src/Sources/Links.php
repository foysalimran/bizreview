<?php
/**
 * Recognizes platforms by the address of a business page, so that a pasted
 * link is all that is needed to add one.
 *
 * @package BizReview
 */

namespace ThemeAtelier\BizReview\Sources;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Hosts of the platforms.
 */
class Links {

	/**
	 * Host names without endings such as ".com" or ".co.uk", by platform. A
	 * name with a dot is compared as it is.
	 *
	 * @return array
	 */
	public static function hosts() {
		$same = array( 'facebook', 'trustpilot', 'yelp', 'bbb', 'feefo', 'sitejabber', 'yell', 'airbnb', 'booking', 'tripadvisor', 'expedia', 'hotels', 'vrbo', 'agoda', 'hostelworld', 'getyourguide', 'viator', 'opentable', 'thefork', 'foursquare', 'ubereats', 'doordash', 'deliveroo', 'etsy', 'amazon', 'ebay', 'aliexpress', 'walmart', 'g2', 'capterra', 'getapp', 'producthunt', 'houzz', 'angi', 'thumbtack', 'checkatrade', 'zillow', 'realtor', 'cars', 'dealerrater', 'theknot', 'weddingwire', 'healthgrades', 'zocdoc', 'ratemds', 'avvo', 'glassdoor', 'indeed', 'udemy', 'upwork', 'fiverr' );
		return array_map(
			static function ( $id ) {
				return array( $id );
			},
			array_combine( $same, $same )
		) + array(
			'google'     => array( 'maps.google', 'g.page', 'maps.app.goo.gl', 'goo.gl', 'share.google', 'google' ),
			'googleplay' => array( 'play.google.com' ),
			'appstore'   => array( 'apps.apple.com', 'itunes.apple.com' ),
			'wordpress'  => array( 'wordpress.org' ),
			'reviewsio'  => array( 'reviews.io', 'reviews.co.uk' ),
			'judgeme'    => array( 'judge.me' ),
			'shopify'    => array( 'apps.shopify.com' ),
		);
	}
}
