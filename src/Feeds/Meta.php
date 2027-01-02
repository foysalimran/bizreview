<?php
/**
 * What Facebook Pages and Instagram accounts linked to them have in common:
 * both are read through the Graph API of Facebook with the token of a Page.
 *
 * @package BizReview
 */

namespace ThemeAtelier\BizReview\Feeds;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Graph API.
 */
trait Meta {

	/**
	 * What to know about the Pages of the last choices().
	 *
	 * @var string
	 */
	private $notice = '';

	/**
	 * Why a Page may be missing from choices().
	 *
	 * @return string
	 */
	public function notice() {
		return $this->notice;
	}

	/**
	 * Ask the API.
	 *
	 * @param string $path  Path.
	 * @param array  $args  Query.
	 * @param string $token Token.
	 * @return array|\WP_Error
	 */
	protected function graph( $path, array $args, $token ) {
		$version = (string) apply_filters( 'bizreview_facebook_api_version', 'v27.0' );
		return $this->json( 'https://graph.facebook.com/' . $version . '/' . $path . '?' . http_build_query( $args + array( 'access_token' => $token ), '', '&', PHP_QUERY_RFC3986 ) );
	}

	/**
	 * Pages a token can read: those of a person, or the one Page it is for.
	 *
	 * @param string $token  Token.
	 * @param string $fields Fields of a Page.
	 * @param array  $tokens Answer of the connection service, after a sign-in.
	 * @return array[]|\WP_Error Each with "access_token".
	 */
	protected function pages( $token, $fields, array $tokens = array() ) {
		$this->notice = '';

		$pages  = array();
		$args   = array(
			'fields' => $fields . ',access_token',
			'limit'  => 100,
		);
		$answer = $this->graph( 'me/accounts', $args, $token );
		$error  = is_wp_error( $answer ) ? $answer : null;
		// Agencies can have hundreds.
		for ( $i = 0; $i < 5 && ! is_wp_error( $answer ); $i++ ) {
			foreach ( isset( $answer['data'] ) ? (array) $answer['data'] : array() as $page ) {
				if ( ! empty( $page['access_token'] ) ) {
					$page['id'] = (string) $page['id'];
					$pages[]    = $page;
				}
			}
			$after = isset( $answer['paging']['next'], $answer['paging']['cursors']['after'] ) ? $answer['paging']['cursors']['after'] : '';
			if ( '' === $after ) {
				break;
			}
			$answer = $this->graph( 'me/accounts', $args + array( 'after' => $after ), $token );
		}
		if ( ! $error ) {
			$pages = array_merge( $pages, $this->ticked( $token, $args['fields'], array_column( $pages, 'id' ), $tokens ) );
		}
		if ( $pages ) {
			return $pages;
		}
		// "category" only exists on Pages, so a person gives an error here.
		$page = $this->graph( 'me', array( 'fields' => $fields . ( false === strpos( $fields, 'category' ) ? ',category' : '' ) ), $token );
		if ( ! is_wp_error( $page ) && isset( $page['id'], $page['name'] ) ) {
			$page['id'] = (string) $page['id'];
			return array( array( 'access_token' => $token ) + $page );
		}
		return $error ? $error : array();
	}

	/**
	 * Pages ticked in the sign-in that "me/accounts" leaves out. It does so
	 * with Pages that are managed through a business portfolio.
	 *
	 * Facebook tells only the app itself, or its developers, which Pages were
	 * ticked. So the connection service sends their IDs as "pages". The list is
	 * empty when the person allowed all Pages: Facebook names none then.
	 *
	 * @param string   $token  Token of the person.
	 * @param string   $fields Fields of a Page, with access_token.
	 * @param string[] $known  IDs of the Pages that are known already.
	 * @param array    $tokens Answer of the connection service.
	 * @return array[] Each with "access_token".
	 */
	private function ticked( $token, $fields, array $known, array $tokens ) {
		$ids = isset( $tokens['pages'] ) ? (array) $tokens['pages'] : $this->named( $token );
		$ids = array_values( array_unique( array_filter( array_map( 'strval', array_filter( $ids, 'is_scalar' ) ), 'ctype_digit' ) ) );
		if ( ! $ids ) {
			$this->notice = __( 'If a Page is missing, sign in again. In the Facebook window, click “Edit settings” if you see it, choose “Opt in to current Pages only” and tick the Page.', 'bizreview' );
			return array();
		}
		$ids    = array_values( array_diff( $ids, $known ) );
		$pages  = array();
		$reason = '';
		$until  = time() + 20;
		// Facebook reads up to 50 at once. 200 are enough for an agency.
		foreach ( array_chunk( array_slice( $ids, 0, 200 ), 50 ) as $group ) {
			$found = time() < $until ? $this->graph(
				'',
				array(
					'ids'    => implode( ',', $group ),
					'fields' => $fields,
				),
				$token
			) : array();
			if ( is_wp_error( $found ) ) {
				// One Page that cannot be read spoils the whole answer.
				$reason = $found->get_error_message();
				$found  = array();
				foreach ( count( $group ) > 1 ? $group : array() as $id ) {
					$page = time() < $until ? $this->graph( $id, array( 'fields' => $fields ), $token ) : array();
					if ( is_wp_error( $page ) ) {
						$reason = $page->get_error_message();
					} else {
						$found[] = $page;
					}
				}
			}
			foreach ( $found as $page ) {
				if ( ! empty( $page['access_token'] ) && isset( $page['id'], $page['name'] ) ) {
					$page['id'] = (string) $page['id'];
					$pages[]    = $page;
				}
			}
		}
		if ( '' === $reason && time() >= $until ) {
			$reason = __( 'Facebook took too long to answer. Please try again.', 'bizreview' );
		}
		$missing = count( $ids ) - count( $pages );
		if ( $missing ) {
			/* translators: %d: number of Pages. */
			$this->notice = sprintf( _n( '%d Page you ticked could not be read.', '%d Pages you ticked could not be read.', $missing, 'bizreview' ), $missing ) . ' '
				. ( '' !== $reason ? $reason : __( 'Check that you have full access on Facebook, then sign in again.', 'bizreview' ) );
		}
		return $pages;
	}

	/**
	 * IDs of the ticked Pages from Facebook itself. Works for developers of the
	 * app only; others get them from the connection service.
	 *
	 * @param string $token Token of the person.
	 * @return array
	 */
	private function named( $token ) {
		$answer = $this->graph( 'debug_token', array( 'input_token' => $token ), $token );
		foreach ( ! is_wp_error( $answer ) && isset( $answer['data']['granular_scopes'] ) ? (array) $answer['data']['granular_scopes'] : array() as $scope ) {
			if ( isset( $scope['scope'], $scope['target_ids'] ) && 'pages_show_list' === $scope['scope'] ) {
				return (array) $scope['target_ids'];
			}
		}
		return array();
	}

	/**
	 * "First (1), Second (2)".
	 *
	 * @param array[] $rows Rows.
	 * @param string  $name Key of the name.
	 * @param string  $id   Key of the id.
	 * @return string
	 */
	protected static function listing( array $rows, $name, $id ) {
		return implode(
			', ',
			array_map(
				static function ( $row ) use ( $name, $id ) {
					return sanitize_text_field( $row[ $name ] . ' (' . $row[ $id ] . ')' );
				},
				array_slice( $rows, 0, 10 )
			)
		);
	}
}
