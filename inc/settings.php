<?php
/**
 * Plugin settings: defaults, access helpers and the upgrade routine.
 *
 * All settings live in the single "bizreview_options" array that every
 * version of the plugin (and BizReview Pro) has used. New keys are only ever
 * added; existing keys ("gookey", "gplaceid", "fbkey", "yelpkey") keep their
 * names and meaning.
 *
 * @package BizReview
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Schema version of the stored settings. Bump when an upgrade step is added.
 */
define( 'BIZREVIEW_DB_VERSION', '1.6.0' );

/**
 * Default values for every setting.
 *
 * @return array
 */
function bizreview_option_defaults() {
	return array(
		'gookey'      => '',
		'gplaceid'    => '',
		// auto = Places API (New) first, then the legacy Places API.
		'api_version' => 'auto',
		// Review language (BCP-47, e.g. "en", "de", "pt-BR"). Empty = the language of the site.
		'language'    => '',
		'cache_hours' => 6,
	);
}

/**
 * Stored settings merged over the defaults.
 *
 * @return array
 */
function bizreview_get_options() {
	$stored = get_option( 'bizreview_options', array() );
	if ( ! is_array( $stored ) ) {
		$stored = array();
	}
	$options = array_merge( bizreview_option_defaults(), $stored );
	// Until it is chosen: a site that asked for a language keeps getting it.
	if ( ! isset( $options['review_text'] ) || ! in_array( $options['review_text'], array( 'original', 'translated' ), true ) ) {
		$options['review_text'] = '' === (string) $options['language'] ? 'original' : 'translated';
	}
	return $options;
}

/**
 * One setting value.
 *
 * @param string $key     Setting key.
 * @param mixed  $default Fallback when the key is unknown.
 * @return mixed
 */
function bizreview_get_option( $key, $default = '' ) {
	$options = bizreview_get_options();
	return array_key_exists( $key, $options ) ? $options[ $key ] : $default;
}

/**
 * Sanitize the "bizreview_options" array before it is saved.
 *
 * Keys the settings form does not post (for example the Facebook and Yelp
 * keys used by BizReview Pro) are carried over from the stored value so a
 * save in the free plugin never wipes them.
 *
 * @param mixed $input Raw option value submitted to options.php.
 * @return array
 */
function bizreview_sanitize_options( $input ) {
	$stored = get_option( 'bizreview_options', array() );
	$stored = is_array( $stored ) ? $stored : array();
	if ( ! is_array( $input ) ) {
		return $stored;
	}

	$clean = array_merge( $stored, map_deep( $input, 'sanitize_text_field' ) );

	$clean['gookey']   = isset( $clean['gookey'] ) ? trim( $clean['gookey'] ) : '';
	$clean['gplaceid'] = isset( $clean['gplaceid'] ) ? trim( $clean['gplaceid'] ) : '';

	$versions             = array( 'auto', 'new', 'legacy' );
	$clean['api_version'] = ( isset( $clean['api_version'] ) && in_array( $clean['api_version'], $versions, true ) ) ? $clean['api_version'] : 'auto';

	$language          = isset( $clean['language'] ) ? trim( $clean['language'] ) : '';
	$clean['language'] = preg_match( '/^[A-Za-z]{2,3}(-[A-Za-z0-9]{2,8})?$/', $language ) ? $language : '';

	if ( isset( $clean['review_text'] ) && ! in_array( $clean['review_text'], array( 'original', 'translated' ), true ) ) {
		unset( $clean['review_text'] );
	}

	$hours                = isset( $clean['cache_hours'] ) ? absint( $clean['cache_hours'] ) : 6;
	$clean['cache_hours'] = max( 1, min( 24, $hours ? $hours : 6 ) );

	// New settings mean new data: drop cached Places responses.
	if ( ( $stored['gookey'] ?? '' ) !== $clean['gookey']
		|| ( $stored['api_version'] ?? 'auto' ) !== $clean['api_version']
		|| ( $stored['language'] ?? '' ) !== $clean['language']
		|| (int) ( $stored['cache_hours'] ?? 6 ) !== $clean['cache_hours']
		|| ( $stored['review_text'] ?? '' ) !== ( $clean['review_text'] ?? '' ) ) {
		bizreview_flush_cache();
	}

	return $clean;
}

/**
 * Delete every cached Places response.
 *
 * Cache keys are hashed, so the list of keys in use is tracked in an option.
 *
 * @return int Number of cache entries removed.
 */
function bizreview_flush_cache() {
	$keys = get_option( 'bizreview_cache_keys', array() );
	$keys = is_array( $keys ) ? $keys : array();
	foreach ( $keys as $key ) {
		delete_transient( $key );
		delete_transient( $key . '_err' );
	}
	delete_option( 'bizreview_cache_keys' );
	return count( $keys );
}

/**
 * Upgrade stored data from earlier versions.
 *
 * 1.6.x and earlier stored only "gookey" and "gplaceid" (plus "fbkey" and
 * "yelpkey" from the hidden Pro fields). The new keys are added with their
 * defaults; nothing existing is renamed or removed. Runs once per version.
 *
 * @return void
 */
function bizreview_maybe_upgrade() {
	$installed = get_option( 'bizreview_db_version', '' );
	if ( version_compare( (string) $installed, BIZREVIEW_DB_VERSION, '>=' ) ) {
		return;
	}

	$stored = get_option( 'bizreview_options', false );
	if ( false === $stored ) {
		// Fresh install: store the defaults so the settings form is complete.
		add_option( 'bizreview_options', bizreview_option_defaults() );
	} elseif ( is_array( $stored ) ) {
		// Existing install: add missing keys, keep every stored value.
		$upgraded = array_merge( bizreview_option_defaults(), $stored );
		if ( $upgraded !== $stored ) {
			update_option( 'bizreview_options', $upgraded );
		}
	}

	// 1.6.0 cached responses under keys that were never tracked. They expire
	// within 6 hours on their own and use a different key format, so they are
	// simply left to expire.

	update_option( 'bizreview_db_version', BIZREVIEW_DB_VERSION );
}
add_action( 'init', 'bizreview_maybe_upgrade', 5 );
