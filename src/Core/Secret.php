<?php
/**
 * Encrypts access keys before they are written to the database.
 *
 * @package BizReview
 */

namespace ThemeAtelier\BizReview\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Uses the site's own salts, so a copy of the database alone does not reveal
 * the keys. On another site, or with new salts, the keys are entered again.
 */
class Secret {

	const CIPHER = 'aes-256-gcm';

	/**
	 * Encrypt.
	 *
	 * @param string $plain Text.
	 * @return string
	 */
	public static function lock( $plain ) {
		if ( '' === (string) $plain ) {
			return '';
		}
		if ( ! function_exists( 'openssl_encrypt' ) ) {
			return '0:' . $plain;
		}
		$iv   = random_bytes( 12 );
		$tag  = '';
		$text = openssl_encrypt( $plain, self::CIPHER, self::key(), OPENSSL_RAW_DATA, $iv, $tag );
		return '1:' . base64_encode( $iv . $tag . $text ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- Binary to text.
	}

	/**
	 * Decrypt.
	 *
	 * @param string $locked Text from lock().
	 * @return string Empty when it cannot be read.
	 */
	public static function unlock( $locked ) {
		$locked = (string) $locked;
		if ( 0 === strpos( $locked, '0:' ) ) {
			return substr( $locked, 2 );
		}
		$raw = 0 === strpos( $locked, '1:' ) && function_exists( 'openssl_decrypt' ) ? base64_decode( substr( $locked, 2 ), true ) : false; // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- Text to binary.
		if ( ! $raw || strlen( $raw ) < 29 ) {
			return '';
		}
		$plain = openssl_decrypt( substr( $raw, 28 ), self::CIPHER, self::key(), OPENSSL_RAW_DATA, substr( $raw, 0, 12 ), substr( $raw, 12, 16 ) );
		return false === $plain ? '' : $plain;
	}

	/**
	 * Key made from the site's salts.
	 *
	 * @return string
	 */
	private static function key() {
		return hash( 'sha256', 'bizreview|' . wp_salt( 'auth' ), true );
	}
}
