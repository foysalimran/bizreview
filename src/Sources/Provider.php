<?php
/**
 * A place reviews come from.
 *
 * Every provider hands out the same two things, so the layouts do not need
 * to know where a review was written:
 *
 * business: name, url, address, rating, count, write_url
 * review:   author, author_url, avatar, rating, time, date, text, title,
 *           platform, platform_name, platform_logo, url, item, item_url, notes
 *
 * @package BizReview
 */

namespace ThemeAtelier\BizReview\Sources;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Base class of the providers.
 */
abstract class Provider {

	/**
	 * Name shown to the user.
	 *
	 * @return string
	 */
	abstract public function label();

	/**
	 * Business and reviews for a widget.
	 *
	 * @param array $source   Source from SourceStore.
	 * @param array $settings Widget settings.
	 * @return array|\WP_Error { business, reviews }
	 */
	abstract public function fetch( array $source, array $settings );

	/**
	 * Whether an account has to be connected first.
	 *
	 * @return bool
	 */
	public function needs_account() {
		return false;
	}

	/**
	 * Whether the provider can be used on this site.
	 *
	 * @return bool
	 */
	public function available() {
		return true;
	}

	/**
	 * Fields of the connect form. One may be "secret": it is encrypted.
	 *
	 * @return array[] id, label, help, link, link_text, placeholder, options, secret, optional.
	 */
	public function fields() {
		return array();
	}

	/**
	 * Check what the user entered and describe the account.
	 *
	 * @param array  $values Values by field id.
	 * @param string $secret Access key.
	 * @return array|\WP_Error { account, settings, business }
	 */
	public function connect( array $values, $secret ) {
		unset( $values, $secret );
		return new \WP_Error( 'bizreview_source', __( 'This platform needs no connection.', 'bizreview' ) );
	}

	/**
	 * Address where a customer can write a review.
	 *
	 * @param array $source Source.
	 * @return string Empty when unknown.
	 */
	public function review_link( array $source ) {
		return isset( $source['settings']['url'] ) ? (string) $source['settings']['url'] : '';
	}

	/**
	 * Access key saved in the settings by an earlier version.
	 *
	 * @return string
	 */
	public function saved_secret() {
		return '';
	}

	/**
	 * Sign-in that connects it: google, facebook or empty.
	 *
	 * @return string
	 */
	public function sign_in() {
		return '';
	}

	/**
	 * What the person who signed in can connect.
	 *
	 * @param array $tokens Tokens of the sign-in.
	 * @return array[]|\WP_Error Each: id, name, detail, secret, settings.
	 */
	public function choices( array $tokens ) {
		unset( $tokens );
		return array();
	}

	/**
	 * What to know about the last choices(), e.g. why one may be missing.
	 *
	 * @return string
	 */
	public function notice() {
		return '';
	}

	/**
	 * What the platform allows. The editor hides options that are not.
	 *
	 * @return array {
	 *     store:    reviews may be saved in the database
	 *     max:      most reviews it returns, 0 for any number
	 *     names:    reviewer names may be shortened
	 *     sort:     the order may be changed
	 *     filter:   reviews may be left out
	 *     combine:  may be shown together with other sources
	 *     sitewide: may be asked on every page of the site
	 * }
	 */
	public function rules() {
		return array(
			'store'    => true,
			'max'      => 0,
			'names'    => true,
			'sort'     => true,
			'filter'   => true,
			'combine'  => true,
			'sitewide' => true,
		);
	}
}
