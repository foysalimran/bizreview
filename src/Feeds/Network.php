<?php
/**
 * A social network whose posts can be shown. Loading, caching and error texts
 * are those of the review platforms.
 *
 * @package BizReview
 */

namespace ThemeAtelier\BizReview\Feeds;

use ThemeAtelier\BizReview\Core\SourceStore;
use ThemeAtelier\BizReview\Sources\Remote;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Network. load() returns { profile, posts }.
 */
abstract class Network extends Remote {

	/**
	 * Whether one key works for every account.
	 */
	const SHARES_SECRET = false;

	/**
	 * Id of the network, e.g. "youtube".
	 *
	 * @return string
	 */
	abstract public function platform();

	/**
	 * Ways to connect an account, the easiest first.
	 *
	 * @return array[] {
	 *     id, title, note, icon: signin|facebook|token|key|link|hashtag|calendar
	 *     app:    sign-in of the connection service, or
	 *     fields: a form, see Provider::fields()
	 *     points: list of { yes|no|info, text }
	 *     needs:  { text, way } Why it cannot be used yet, and the way to use first.
	 * }
	 */
	abstract public function ways();

	/**
	 * Network this one is a part of, e.g. "instagram" for its hashtags.
	 *
	 * @return string
	 */
	public function home() {
		return $this->platform();
	}

	/**
	 * How an account is connected, for the list of accounts.
	 *
	 * @param array $source Source.
	 * @return string
	 */
	public function kind( array $source ) {
		return $this->label();
	}

	/**
	 * Seconds between two loads in the background.
	 *
	 * @return int
	 */
	protected function every() {
		return HOUR_IN_SECONDS;
	}

	/**
	 * Key of an account connected before.
	 *
	 * @return string
	 */
	public function saved_secret() {
		if ( static::SHARES_SECRET ) {
			foreach ( SourceStore::feeds() as $source ) {
				if ( $source['provider'] === $this->id() && '' !== $source['secret'] ) {
					return $source['secret'];
				}
			}
		}
		return '';
	}

	/**
	 * Find the account in what the user typed.
	 *
	 * @param array  $values Values by field id, and "way".
	 * @param string $secret Key or token.
	 * @return array|\WP_Error { account, settings, secret? }
	 */
	abstract protected function find( array $values, $secret );

	/**
	 * Provider id in the table of sources.
	 *
	 * @return string
	 */
	public function id() {
		return 'feed_' . $this->platform();
	}

	/**
	 * Color and letter of the mark.
	 *
	 * @return array { color, letter }
	 */
	abstract public function look();

	/**
	 * Shape of its pictures: square, portrait, tall or wide.
	 *
	 * @return string
	 */
	public function ratio() {
		return 'square';
	}

	/**
	 * Whether small copies of the pictures are kept on this site. Links to the
	 * originals stop working after hours or days on most networks.
	 *
	 * @return bool
	 */
	public function keeps_images() {
		return true;
	}

	/**
	 * Not used: find() gets the key as well.
	 *
	 * @param array $values Values.
	 * @return array|\WP_Error
	 */
	protected function account( array $values ) {
		return $this->find( $values, '' );
	}

	/**
	 * Check an account before it is saved.
	 *
	 * @param array  $values Values by field id.
	 * @param string $secret Key or token.
	 * @return array|\WP_Error { account, settings, secret, profile }
	 */
	public function connect( array $values, $secret ) {
		$found = $this->find( $values, $secret );
		if ( is_wp_error( $found ) ) {
			return $found;
		}
		$found += array( 'secret' => $secret );
		$data   = $this->data(
			array(
				'provider' => $this->id(),
				'account'  => $found['account'],
				'settings' => $found['settings'],
				'secret'   => $found['secret'],
			),
			true
		);
		return is_wp_error( $data ) ? $data : $found + array( 'profile' => $data['profile'] );
	}

	/**
	 * Posts are renewed in the background. This is how long they
	 * stay when a network does not answer.
	 *
	 * @return int
	 */
	protected function ttl() {
		return 3 * DAY_IN_SECONDS;
	}

	/**
	 * Load again in the background, and remember whether it worked.
	 *
	 * @param array $source Source.
	 * @return void
	 */
	public function renew( array $source ) {
		$recent = $this->key( $source ) . '_at';
		if ( $this->every() > HOUR_IN_SECONDS && get_transient( $recent ) ) {
			return;
		}
		$data = $this->check( $source );
		if ( ! is_wp_error( $data ) && $this->every() > HOUR_IN_SECONDS ) {
			set_transient( $recent, 1, $this->every() - 10 * MINUTE_IN_SECONDS );
		}
	}

	/**
	 * Load now, and remember whether it worked.
	 *
	 * @param array $source Source.
	 * @return array|\WP_Error
	 */
	public function check( array $source ) {
		$data  = $this->data( $source, true );
		$error = is_wp_error( $data ) ? mb_substr( $data->get_error_message(), 0, 250 ) : '';
		if ( $error !== $source['error'] ) {
			SourceStore::change( $source['id'], array( 'error' => $error ) );
		}
		return $data;
	}

	/**
	 * Tokens change all the time, the account does not.
	 *
	 * @param array $source Source.
	 * @return string
	 */
	protected function key( array $source ) {
		return 'bizreview_src_' . md5( $source['provider'] . '|' . $source['account'] );
	}

	/**
	 * Renew a token before it runs out. Called every hour.
	 *
	 * @param array $source Source.
	 * @return array Source, with a new secret where needed.
	 */
	public function keep_alive( array $source ) {
		return $source;
	}

	/**
	 * Save a new token.
	 *
	 * @param string $account Account.
	 * @param array  $secret  Token and times.
	 * @return string
	 */
	protected function save_secret( $account, array $secret ) {
		$secret = wp_json_encode( $secret );
		SourceStore::set_secret( $this->id(), $account, $secret );
		return $secret;
	}

	/**
	 * A profile with every key.
	 *
	 * @param array $values Known values.
	 * @return array
	 */
	protected static function profile( array $values ) {
		return $values + array(
			'name'      => '',
			'handle'    => '',
			'url'       => '',
			'avatar'    => '',
			// Wide picture above the profile.
			'cover'     => '',
			'bio'       => '',
			'likes'     => 0,
			'followers' => 0,
			'posts'     => 0,
		);
	}

	/**
	 * A post with every key.
	 *
	 * @param array $values Known values.
	 * @return array
	 */
	protected function post( array $values ) {
		return $values + array(
			'network'  => $this->platform(),
			'id'       => '',
			'type'     => 'text',
			'title'    => '',
			'text'     => '',
			'image'    => '',
			'url'      => '',
			'time'     => 0,
			'likes'    => 0,
			'comments' => 0,
			'views'    => 0,
			// Address of a player, and of a video file.
			'embed'    => '',
			'video'    => '',
			'more'     => array(),
			// Events: where, and the time zone there.
			'place'    => '',
			'zone'     => '',
		);
	}

	/**
	 * Text of a post.
	 *
	 * @param mixed $text Text.
	 * @return string
	 */
	protected static function text( $text ) {
		return trim( sanitize_textarea_field( is_scalar( $text ) ? (string) $text : '' ) );
	}
}
