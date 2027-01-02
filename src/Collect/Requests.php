<?php
/**
 * Emails that ask customers for a review, with a way to say no.
 *
 * @package BizReview
 */

namespace ThemeAtelier\BizReview\Collect;

use ThemeAtelier\BizReview\Core\Installer;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Review requests. Table: one row per person and occasion.
 *
 * Status: waiting, sent, failed, skipped, stopped (the person said no).
 */
class Requests {

	const STOP = 'bizreview_stop';

	/**
	 * Days before the same person may be asked again.
	 */
	const REST = 30;

	/**
	 * Hook in.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'template_redirect', array( __CLASS__, 'stop_page' ), 1 );
	}

	/**
	 * Table name.
	 *
	 * @return string
	 */
	public static function table() {
		global $wpdb;
		return $wpdb->prefix . 'bizreview_requests';
	}

	/**
	 * Whether a person said no.
	 *
	 * @param string $email Address.
	 * @return bool
	 */
	public static function stopped( $email ) {
		global $wpdb;
		$table = self::table();
		return (bool) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM $table WHERE email = %s AND status = 'stopped' LIMIT 1", self::key( $email ) ) ); // phpcs:ignore WordPress.DB -- Own table.
	}

	/**
	 * Whether a person was asked recently or is about to be.
	 *
	 * @param string $email Address.
	 * @return bool
	 */
	public static function recent( $email ) {
		global $wpdb;
		$table = self::table();
		return (bool) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM $table WHERE email = %s AND ( status = 'waiting' OR ( status = 'sent' AND sent_at > %s ) ) LIMIT 1", self::key( $email ), gmdate( 'Y-m-d H:i:s', time() - self::REST * DAY_IN_SECONDS ) ) ); // phpcs:ignore WordPress.DB -- Own table.
	}

	/**
	 * Address in the form it is stored and compared.
	 *
	 * @param string $email Address.
	 * @return string
	 */
	public static function key( $email ) {
		return strtolower( trim( (string) $email ) );
	}

	/**
	 * Add a request.
	 *
	 * @param array $row email, name, link, order_id, due_at (UTC).
	 * @return array|null The row.
	 */
	public static function add( array $row ) {
		if ( ! Installer::ready() ) {
			return null;
		}
		global $wpdb;
		$row = array(
			'email' => self::key( $row['email'] ),
			'name'  => isset( $row['name'] ) ? substr( sanitize_text_field( $row['name'] ), 0, 190 ) : '',
		) + $row + array(
			'link'       => '',
			'order_id'   => 0,
			'status'     => 'waiting',
			'token'      => wp_generate_password( 32, false ),
			'error'      => '',
			'due_at'     => gmdate( 'Y-m-d H:i:s' ),
			'created_at' => gmdate( 'Y-m-d H:i:s' ),
		);
		$wpdb->insert( self::table(), $row ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Own table.
		return $wpdb->insert_id ? array( 'id' => $wpdb->insert_id ) + $row : null;
	}

	/**
	 * Change a request.
	 *
	 * @param int   $id  Row ID.
	 * @param array $row Columns.
	 * @return void
	 */
	public static function change( $id, array $row ) {
		global $wpdb;
		$wpdb->update( self::table(), $row, array( 'id' => (int) $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Own table.
	}

	/**
	 * Request of a secret link.
	 *
	 * @param string $token Token.
	 * @return array|null
	 */
	public static function by_token( $token ) {
		if ( ! Installer::ready() || ! preg_match( '/^[A-Za-z0-9]{32}$/', (string) $token ) ) {
			return null;
		}
		global $wpdb;
		$table = self::table();
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $table WHERE token = %s", $token ), ARRAY_A ); // phpcs:ignore WordPress.DB -- Own table.
	}

	/**
	 * Send a request now.
	 *
	 * @param array $row  Row.
	 * @param array $mail Texts that differ from the settings: subject, text.
	 * @return bool
	 */
	public static function send( array $row, array $mail = array() ) {
		$s = Settings::all();
		if ( self::stopped( $row['email'] ) ) {
			self::change( $row['id'], array( 'status' => 'skipped' ) );
			return false;
		}
		$site  = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
		$fill  = static function ( $text ) use ( $row, $site ) {
			$text = str_replace( array( '{name}', '{site}' ), array( $row['name'], $site ), $text );
			// "Hi ," without a name.
			return preg_replace( '/ +([,!])/', '$1', $text );
		};
		$stop  = add_query_arg( self::STOP, $row['token'], home_url( '/' ) );
		$body  = '<div style="max-width:560px;margin:0 auto;padding:24px;font:16px/1.6 -apple-system,Segoe UI,Roboto,Arial,sans-serif;color:#1f2328">'
			. wpautop( esc_html( $fill( isset( $mail['text'] ) ? $mail['text'] : $s['mail_text'] ) ) )
			. '<p style="margin:28px 0"><a href="' . esc_url( $row['link'] ) . '" style="display:inline-block;padding:12px 26px;border-radius:8px;background:#1f2328;color:#fff;text-decoration:none;font-weight:600">' . esc_html( $s['mail_button'] ) . '</a></p>'
			. '<p style="margin-top:36px;padding-top:16px;border-top:1px solid #e3e6ea;font-size:13px;color:#5f6368">'
			/* translators: %s: site name. */
			. esc_html( sprintf( __( 'You get this email because you were a customer of %s.', 'bizreview' ), $site ) )
			. ' <a href="' . esc_url( $stop ) . '" style="color:#5f6368">' . esc_html__( 'Do not ask me again', 'bizreview' ) . '</a></p></div>';
		$error = '';
		$catch = static function ( $e ) use ( &$error ) {
			$error = $e->get_error_message();
		};
		add_action( 'wp_mail_failed', $catch );
		$sent = wp_mail(
			$row['email'],
			$fill( isset( $mail['subject'] ) ? $mail['subject'] : $s['mail_subject'] ),
			$body,
			array( 'Content-Type: text/html; charset=UTF-8', 'List-Unsubscribe: <' . $stop . '>' )
		);
		remove_action( 'wp_mail_failed', $catch );
		self::change(
			$row['id'],
			array(
				'status'  => $sent ? 'sent' : 'failed',
				'error'   => $sent ? '' : ( '' !== $error ? $error : __( 'The server did not accept the email.', 'bizreview' ) ),
				'sent_at' => gmdate( 'Y-m-d H:i:s' ),
			)
		);
		return $sent;
	}

	/**
	 * Page behind "Do not ask me again". The change needs a click: mail
	 * programs open links to check them.
	 *
	 * @return void
	 */
	public static function stop_page() {
		if ( ! isset( $_GET[ self::STOP ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification -- The secret link is the permission.
			return;
		}
		nocache_headers();
		$row = self::by_token( sanitize_text_field( wp_unslash( $_GET[ self::STOP ] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification -- See above.
		if ( ! $row ) {
			wp_die( esc_html__( 'This link is not valid any more.', 'bizreview' ), '', array( 'response' => 404 ) );
		}
		if ( isset( $_SERVER['REQUEST_METHOD'] ) && 'POST' === $_SERVER['REQUEST_METHOD'] ) {
			global $wpdb;
			$wpdb->update( self::table(), array( 'status' => 'stopped' ), array( 'email' => $row['email'] ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Own table.
			wp_die( esc_html__( 'Done. We will not ask you for a review again.', 'bizreview' ), '', array( 'response' => 200 ) );
		}
		wp_die(
			'<form method="post"><p>' . esc_html__( 'Stop emails that ask you for a review?', 'bizreview' ) . '</p><p><button type="submit" class="button button-large">' . esc_html__( 'Yes, stop them', 'bizreview' ) . '</button></p></form>',
			'',
			array( 'response' => 200 )
		);
	}

	/**
	 * The log.
	 *
	 * @param int $page Page.
	 * @param int $size Rows per page.
	 * @return array { items, total }
	 */
	public static function find( $page, $size ) {
		global $wpdb;
		$table = self::table();
		return array(
			'items' => (array) $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $table ORDER BY id DESC LIMIT %d OFFSET %d", $size, ( $page - 1 ) * $size ), ARRAY_A ), // phpcs:ignore WordPress.DB -- Own table.
			'total' => (int) $wpdb->get_var( "SELECT COUNT(*) FROM $table" ), // phpcs:ignore WordPress.DB -- Own table.
		);
	}

	/**
	 * Rows of a person.
	 *
	 * @param string $email Address.
	 * @return array[]
	 */
	public static function of( $email ) {
		if ( ! Installer::ready() ) {
			return array();
		}
		global $wpdb;
		$table = self::table();
		return (array) $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $table WHERE email = %s", self::key( $email ) ), ARRAY_A ); // phpcs:ignore WordPress.DB -- Own table.
	}

	/**
	 * Delete the rows of a person.
	 *
	 * @param string $email Address.
	 * @return int Number of rows.
	 */
	public static function erase( $email ) {
		if ( ! Installer::ready() ) {
			return 0;
		}
		global $wpdb;
		return (int) $wpdb->delete( self::table(), array( 'email' => self::key( $email ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Own table.
	}
}
