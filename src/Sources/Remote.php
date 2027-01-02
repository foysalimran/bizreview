<?php
/**
 * Base of the providers that ask a platform's official API.
 *
 * The answer is kept for a few hours only where the platform allows it.
 *
 * @package BizReview
 */

namespace ThemeAtelier\BizReview\Sources;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Live provider.
 */
abstract class Remote extends Provider {

	/**
	 * Answers of this request.
	 *
	 * @var array
	 */
	private static $answers = array();

	/**
	 * Ask the platform.
	 *
	 * @param string $account  Account id.
	 * @param array  $settings Settings of the source.
	 * @param string $secret   Access key, empty when none is needed.
	 * @return array|\WP_Error { business, reviews }
	 */
	abstract protected function load( $account, array $settings, $secret );

	/**
	 * Turn what the user typed into an account.
	 *
	 * @param array $values Values by field id.
	 * @return array|\WP_Error { account, settings }
	 */
	abstract protected function account( array $values );

	/**
	 * An account has to be connected.
	 *
	 * @return bool
	 */
	public function needs_account() {
		return true;
	}

	/**
	 * Seconds an answer is kept. 0 keeps nothing, not even briefly.
	 *
	 * @return int
	 */
	protected function ttl() {
		return 6 * HOUR_IN_SECONDS;
	}

	/**
	 * Rules.
	 *
	 * @return array
	 */
	public function rules() {
		return array( 'store' => false ) + parent::rules();
	}

	/**
	 * Check and describe an account before it is saved.
	 *
	 * @param array  $values Values by field id.
	 * @param string $secret Access key.
	 * @return array|\WP_Error { account, settings, business }
	 */
	public function connect( array $values, $secret ) {
		$found = $this->account( $values );
		if ( is_wp_error( $found ) ) {
			return $found;
		}
		$data = $this->load( $found['account'], $found['settings'], $secret );
		if ( is_wp_error( $data ) ) {
			return $data;
		}
		return $found + array( 'business' => $data['business'] );
	}

	/**
	 * Load again in the background. When the platform does not answer, the
	 * reviews already here stay until they run out.
	 *
	 * @param array $source Source.
	 * @return void
	 */
	public function renew( array $source ) {
		$data = $this->load( $source['account'], $source['settings'], $source['secret'] );
		if ( ! is_wp_error( $data ) ) {
			$key = $this->key( $source );
			set_transient( $key, $data, $this->ttl() );
			delete_transient( $key . '_err' );
			self::track( $key );
		}
	}

	/**
	 * What is kept of a source, without asking anybody.
	 *
	 * @param array $source Source.
	 * @return array|null
	 */
	public function kept( array $source ) {
		$data = get_transient( $this->key( $source ) );
		return is_array( $data ) ? $data : null;
	}

	/**
	 * Name under which an answer is kept.
	 *
	 * @param array $source Source.
	 * @return string
	 */
	protected function key( array $source ) {
		return 'bizreview_src_' . md5( $source['provider'] . '|' . $source['account'] . '|' . wp_json_encode( $source['settings'] ) . '|' . $source['secret'] . '|1' );
	}

	/**
	 * Business and all reviews the platform returned.
	 *
	 * @param array $source Source with "secret".
	 * @param bool  $fresh  Ask again.
	 * @return array|\WP_Error
	 */
	public function data( array $source, $fresh = false ) {
		$key = $this->key( $source );
		if ( ! $fresh && isset( self::$answers[ $key ] ) ) {
			return self::$answers[ $key ];
		}
		if ( ! $fresh ) {
			$kept = $this->ttl() ? get_transient( $key ) : false;
			if ( is_array( $kept ) ) {
				self::$answers[ $key ] = $kept;
				return $kept;
			}
			$error = get_transient( $key . '_err' );
			if ( is_string( $error ) && '' !== $error ) {
				return new \WP_Error( 'bizreview_source', $error );
			}
		}
		$data                  = $this->load( $source['account'], $source['settings'], $source['secret'] );
		self::$answers[ $key ] = $data;
		self::track( $key );
		if ( is_wp_error( $data ) ) {
			// Do not make every visitor wait for a platform that is down.
			set_transient( $key . '_err', $data->get_error_message(), 10 * MINUTE_IN_SECONDS );
			return $data;
		}
		delete_transient( $key . '_err' );
		if ( $this->ttl() ) {
			set_transient( $key, $data, $this->ttl() );
		}
		return $data;
	}

	/**
	 * Remember the key, so "Clear review cache" finds it.
	 *
	 * @param string $key Transient name.
	 * @return void
	 */
	private static function track( $key ) {
		$keys = get_option( 'bizreview_cache_keys', array() );
		$keys = is_array( $keys ) ? $keys : array();
		if ( ! in_array( $key, $keys, true ) ) {
			$keys[] = $key;
			update_option( 'bizreview_cache_keys', array_slice( $keys, -200 ), false );
		}
	}

	/**
	 * Reviews for a widget.
	 *
	 * @param array $source   Source.
	 * @param array $settings Widget settings.
	 * @return array|\WP_Error
	 */
	public function fetch( array $source, array $settings ) {
		$data = $this->data( $source );
		if ( is_wp_error( $data ) ) {
			return $data;
		}
		$rules = $this->rules();
		if ( $rules['filter'] ) {
			$data['reviews'] = Filter::apply( $data['reviews'], $settings );
		}
		if ( $rules['sort'] ) {
			$data['reviews'] = Filter::sort( $data['reviews'], $settings['sort'] );
		}
		$data['reviews'] = array_slice( $data['reviews'], 0, (int) $settings['limit'] );
		return $data;
	}

	/**
	 * Request JSON.
	 *
	 * @param string      $url     Address.
	 * @param array       $headers Headers.
	 * @param string|null $body    Body of a POST request.
	 * @return array|\WP_Error
	 */
	protected function json( $url, array $headers = array(), $body = null ) {
		$args     = array(
			'timeout' => 12,
			'headers' => array( 'Accept' => 'application/json' ) + $headers,
		);
		$response = null === $body ? wp_remote_get( $url, $args ) : wp_remote_post( $url, $args + array( 'body' => $body ) );
		if ( is_wp_error( $response ) ) {
			return $response;
		}
		$code = (int) wp_remote_retrieve_response_code( $response );
		$body = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( 200 === $code && is_array( $body ) ) {
			return $body;
		}
		$reason = '';
		foreach ( array( array( 'error', 'message' ), array( 'error', 'description' ), array( 'error' ), array( 'message' ), array( 'Message' ), array( 'detail' ) ) as $path ) {
			$value = $body;
			foreach ( $path as $part ) {
				$value = is_array( $value ) && isset( $value[ $part ] ) ? $value[ $part ] : null;
			}
			if ( is_string( $value ) && '' !== $value ) {
				$reason = $value;
				break;
			}
		}
		if ( '' === $reason && in_array( $code, array( 401, 403 ), true ) ) {
			$reason = __( 'Access was refused. Check the key.', 'bizreview' );
		} elseif ( '' === $reason && 404 === $code ) {
			$reason = __( 'Nothing was found under this address or ID.', 'bizreview' );
		}
		return new \WP_Error(
			'bizreview_source',
			/* translators: 1: platform name, 2: HTTP status code, 3: reason. */
			trim( sprintf( __( '%1$s answered with status %2$d. %3$s', 'bizreview' ), $this->label(), $code, sanitize_text_field( $reason ) ) )
		);
	}

	/**
	 * A business with every key.
	 *
	 * @param array $values Known values.
	 * @return array
	 */
	protected static function business( array $values ) {
		return $values + array(
			'name'      => '',
			'url'       => '',
			'address'   => '',
			'rating'    => 0,
			'count'     => 0,
			'write_url' => '',
		);
	}

	/**
	 * A review with every key.
	 *
	 * @param array $values Known values.
	 * @return array
	 */
	protected static function review( array $values ) {
		return $values + array(
			'author'     => '',
			'author_url' => '',
			'avatar'     => '',
			'rating'     => 0,
			'time'       => 0,
			'text'       => '',
			'title'      => '',
			'platform'   => '',
			'url'        => '',
		);
	}
}
