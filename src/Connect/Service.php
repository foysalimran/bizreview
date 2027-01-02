<?php
/**
 * Sign in with Google, Facebook, Instagram or TikTok through the connection service of the
 * plugin's maker. The service holds the secret of the app, which cannot be
 * shipped in a plugin, and hands the access straight to this site.
 *
 * Nothing is sent before an administrator opens the dialog of a platform
 * that offers a sign-in.
 *
 * @package BizReview
 */

namespace ThemeAtelier\BizReview\Connect;

use ThemeAtelier\BizReview\Admin\Admin;
use ThemeAtelier\BizReview\Core\Secret;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Client of the service.
 */
class Service {

	const URL    = 'https://themeatelier.net/wp-json/bizreview-connect/v1';
	const ACTION = 'bizreview_connect';
	const STATUS = 'bizreview_connect_status';
	const APPS   = array( 'google', 'facebook', 'instagram', 'instagram_page', 'tiktok' );

	/**
	 * Hook in.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'admin_post_' . self::ACTION, array( __CLASS__, 'finish' ) );
	}

	/**
	 * Address of the service.
	 *
	 * @return string
	 */
	private static function url() {
		return untrailingslashit( defined( 'BIZREVIEW_CONNECT_URL' ) ? BIZREVIEW_CONNECT_URL : self::URL );
	}

	/**
	 * Its name, to tell where the browser goes.
	 *
	 * @return string
	 */
	public static function host() {
		return (string) wp_parse_url( self::url(), PHP_URL_HOST );
	}

	/**
	 * Which sign-ins work at the moment.
	 *
	 * @param bool $fresh Ask the service again.
	 * @return array By app: bool
	 */
	public static function status( $fresh = false ) {
		$status = $fresh ? false : get_transient( self::STATUS );
		if ( ! is_array( $status ) ) {
			$answer = self::call( 'status' );
			$failed = is_wp_error( $answer );
			$status = array();
			foreach ( self::APPS as $app ) {
				$status[ $app ] = ! $failed && ! empty( $answer[ $app ] );
			}
			set_transient( self::STATUS, $status, in_array( false, $status, true ) ? 10 * MINUTE_IN_SECONDS : 6 * HOUR_IN_SECONDS );
		}
		return $status;
	}

	/**
	 * Begin a sign-in.
	 *
	 * @param string $app  One of APPS.
	 * @param string $aim  What it is for: reviews|feed.
	 * @param string $back Screen of the app to return to.
	 * @return array { flow, url }
	 */
	public static function begin( $app, $aim, $back ) {
		$flow     = bin2hex( random_bytes( 16 ) );
		$verifier = bin2hex( random_bytes( 32 ) );
		self::keep(
			$flow,
			array(
				'app'      => $app,
				'aim'      => $aim,
				'back'     => $back,
				'verifier' => $verifier,
			)
		);
		$return = add_query_arg(
			array(
				'action' => self::ACTION,
				'flow'   => $flow,
			),
			admin_url( 'admin-post.php' )
		);
		return array(
			'flow' => $flow,
			'url'  => add_query_arg(
				array(
					'challenge' => hash( 'sha256', $verifier ),
					'return'    => rawurlencode( $return ),
				),
				self::url() . '/start/' . $app
			),
		);
	}

	/**
	 * The browser comes back: on to the screen where the sign-in began.
	 *
	 * @return void
	 */
	public static function finish() {
		// phpcs:disable WordPress.Security.NonceVerification -- "flow" is a random value made for this user, and "code" only works with the verifier kept here.
		$flow = isset( $_GET['flow'] ) ? sanitize_key( wp_unslash( $_GET['flow'] ) ) : '';
		$code = isset( $_GET['code'] ) ? sanitize_key( wp_unslash( $_GET['code'] ) ) : '';
		$why  = isset( $_GET['error'] ) ? sanitize_key( wp_unslash( $_GET['error'] ) ) : '';
		// phpcs:enable
		$kept  = current_user_can( 'manage_options' ) ? self::kept( $flow ) : null;
		$error = '';
		if ( ! $kept || empty( $kept['verifier'] ) ) {
			$error = __( 'This sign-in has expired. Please start again.', 'bizreview' );
		} elseif ( '' === $code ) {
			$messages = array(
				'denied'     => __( 'You closed the sign-in before it was finished.', 'bizreview' ),
				'permission' => __( 'The permission was not ticked. Please sign in again and allow BizReview to read what you want to show.', 'bizreview' ),
			);
			$error    = isset( $messages[ $why ] ) ? $messages[ $why ] : __( 'The sign-in did not work. Please try again.', 'bizreview' );
		} else {
			$tokens = self::call(
				'token',
				array(
					'code'     => $code,
					'verifier' => $kept['verifier'],
				)
			);
			if ( is_wp_error( $tokens ) || empty( $tokens['access_token'] ) ) {
				$error = __( 'The sign-in did not work. Please try again.', 'bizreview' );
			} else {
				unset( $kept['verifier'] );
				$kept['tokens'] = Secret::lock( wp_json_encode( $tokens ) );
				self::keep( $flow, $kept );
			}
		}
		$home = admin_url( 'admin.php?page=' . Admin::PAGE_SLUG );
		if ( ! $kept ) {
			wp_die(
				esc_html( $error ),
				'BizReview',
				array(
					'response'  => 400,
					'link_url'  => esc_url( $home ),
					'link_text' => esc_html__( 'Back to BizReview', 'bizreview' ),
				)
			);
		}
		if ( '' !== $error ) {
			$kept['error'] = $error;
			self::keep( $flow, $kept );
		}
		nocache_headers();
		// Instagram has a window of its own, see InstagramRest.
		wp_safe_redirect( $home . '#' . $kept['back'] . ( 0 === strpos( $kept['app'], 'instagram' ) ? '?instagram=' . $flow : '?signin=' . $flow . '&app=' . $kept['app'] . '&aim=' . $kept['aim'] ) );
		exit;
	}

	/**
	 * Tokens of a finished sign-in.
	 *
	 * @param string $flow Sign-in.
	 * @return array|\WP_Error { app, aim, tokens }
	 */
	public static function tokens( $flow ) {
		$kept = self::kept( $flow );
		if ( $kept && ! empty( $kept['error'] ) ) {
			return new \WP_Error( 'bizreview_connect', $kept['error'] );
		}
		$tokens = $kept && ! empty( $kept['tokens'] ) ? json_decode( Secret::unlock( $kept['tokens'] ), true ) : null;
		if ( ! is_array( $tokens ) ) {
			return new \WP_Error( 'bizreview_connect', __( 'This sign-in has expired. Please start again.', 'bizreview' ) );
		}
		return array(
			'app'    => $kept['app'],
			'aim'    => $kept['aim'],
			'tokens' => $tokens,
		);
	}

	/**
	 * Forget a sign-in.
	 *
	 * @param string $flow Sign-in.
	 * @return void
	 */
	public static function forget( $flow ) {
		delete_transient( self::name( $flow ) );
	}

	/**
	 * Access token of a Google sign-in, renewed when it has run out.
	 *
	 * @param string $refresh Refresh token.
	 * @return string|\WP_Error
	 */
	public static function google_token( $refresh ) {
		$name = 'bizreview_access_' . md5( $refresh );
		$kept = Secret::unlock( (string) get_transient( $name ) );
		if ( '' !== $kept ) {
			return $kept;
		}
		$answer = self::refresh( 'google', $refresh );
		if ( is_wp_error( $answer ) ) {
			return 'ended' === $answer->get_error_code()
				? new \WP_Error( 'bizreview_source', __( 'Google has ended the access. Sign in again under Platforms.', 'bizreview' ) )
				: $answer;
		}
		self::remember_access( $refresh, $answer );
		return (string) $answer['access_token'];
	}

	/**
	 * Get a new access token.
	 *
	 * @param string $app     google|tiktok.
	 * @param string $refresh Refresh token.
	 * @return array|\WP_Error Code "ended" when the access was taken back.
	 */
	public static function refresh( $app, $refresh ) {
		return self::call(
			'refresh',
			array(
				'app'           => $app,
				'refresh_token' => $refresh,
			)
		);
	}

	/**
	 * Keep an access token until shortly before it runs out.
	 *
	 * @param string $refresh Refresh token it belongs to.
	 * @param array  $tokens  access_token, expires_in.
	 * @return void
	 */
	public static function remember_access( $refresh, array $tokens ) {
		set_transient( 'bizreview_access_' . md5( $refresh ), Secret::lock( (string) $tokens['access_token'] ), max( 60, (int) $tokens['expires_in'] - 120 ) );
	}

	/**
	 * Ask the service.
	 *
	 * @param string     $path Path.
	 * @param array|null $body Fields; a GET request without.
	 * @return array|\WP_Error
	 */
	private static function call( $path, $body = null ) {
		$args     = array(
			'timeout'    => 'status' === $path ? 6 : 20,
			'user-agent' => 'BizReview/' . BIZREVIEW_VERSION,
		);
		$url      = self::url() . '/' . $path;
		$response = null === $body ? wp_remote_get( $url, $args ) : wp_remote_post( $url, $args + array( 'body' => $body ) );
		$answer   = is_wp_error( $response ) ? null : json_decode( wp_remote_retrieve_body( $response ), true );
		if ( is_array( $answer ) && 200 === (int) wp_remote_retrieve_response_code( $response ) ) {
			return $answer;
		}
		return new \WP_Error( is_array( $answer ) && isset( $answer['code'] ) ? sanitize_key( $answer['code'] ) : 'unreachable', __( 'The connection service did not answer. Please try again in a few minutes.', 'bizreview' ) );
	}

	/**
	 * Keep a sign-in for the current user.
	 *
	 * @param string $flow Sign-in.
	 * @param array  $data Data.
	 * @return void
	 */
	private static function keep( $flow, array $data ) {
		$data['user'] = get_current_user_id();
		set_transient( self::name( $flow ), $data, 30 * MINUTE_IN_SECONDS );
	}

	/**
	 * A sign-in the current user began.
	 *
	 * @param string $flow Sign-in.
	 * @return array|null
	 */
	private static function kept( $flow ) {
		$data = preg_match( '/^[a-f0-9]{32}$/', $flow ) ? get_transient( self::name( $flow ) ) : null;
		return is_array( $data ) && get_current_user_id() === $data['user'] ? $data : null;
	}

	/**
	 * Name of the transient.
	 *
	 * @param string $flow Sign-in.
	 * @return string
	 */
	private static function name( $flow ) {
		return 'bizreview_flow_' . $flow;
	}
}
