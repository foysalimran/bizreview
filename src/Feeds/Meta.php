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
	 * @return array[]|\WP_Error Each with "access_token".
	 */
	protected function pages( $token, $fields ) {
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
