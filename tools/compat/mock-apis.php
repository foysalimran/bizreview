<?php
/**
 * Test only: fixed answers of the Google, Facebook and Yelp APIs.
 *
 * Copy to wp-content/mu-plugins/ of a throwaway site. All data is fictional.
 *
 * @package BizReview
 */

defined( 'ABSPATH' ) || exit;

add_filter(
	'pre_http_request',
	static function ( $pre, $args, $url ) {
		$people = array(
			array( 'Sofia Bennett', 5, '2 days ago', 2, 'We came for a birthday dinner and everything was perfect. The truffle pasta is the best I have had outside Italy, and our server remembered every allergy without being reminded. Already planning our next visit.' ),
			array( 'Marcus Lee', 5, 'a week ago', 7, 'Great brunch spot & lovely terrace.' ),
			array( 'Priya Raman', 4, '2 weeks ago', 14, "Lovely atmosphere and friendly staff.\n\nIt was busy, but the lemon tart was \"outstanding\"." ),
			array( 'Daniel Ortiz', 3, '3 weeks ago', 21, '' ),
			array( 'Hannah Clarke', 2, 'a month ago', 30, 'Not my favourite <evening>, sadly.' ),
		);
		$now  = 1765152000;
		$body = null;
		$code = 200;
		if ( false !== strpos( $url, 'places.googleapis.com' ) ) {
			if ( false !== strpos( $url, 'ChIJbroken' ) ) {
				$code = 400;
				$body = array( 'error' => array( 'code' => 400, 'message' => 'API key not valid.', 'status' => 'INVALID_ARGUMENT' ) );
			} else {
				$body = array(
					'id'                  => 'ChIJdemo',
					'displayName'         => array( 'text' => 'Olive & Thyme Bistro' ),
					'rating'              => 4.6,
					'userRatingCount'     => 1287,
					'googleMapsUri'       => 'https://maps.google.com/?cid=1',
					'formattedAddress'    => '12 Market Street, Springfield',
					'nationalPhoneNumber' => '(555) 010-2000',
					'reviews'             => array(),
				);
				foreach ( $people as $r ) {
					$body['reviews'][] = array(
						'relativePublishTimeDescription' => $r[2],
						'rating'            => $r[1],
						'text'              => array( 'text' => $r[4], 'languageCode' => 'en' ),
						'authorAttribution' => array( 'displayName' => $r[0], 'uri' => 'https://www.google.com/maps/contrib/1', 'photoUri' => '' ),
						'publishTime'       => gmdate( 'Y-m-d\TH:i:s\Z', $now - $r[3] * DAY_IN_SECONDS ),
						'googleMapsUri'     => 'https://maps.google.com/review/1',
					);
				}
			}
		} elseif ( false !== strpos( $url, 'graph.facebook.com' ) ) {
			if ( false !== strpos( $url, 'ratings' ) ) {
				$body = array( 'data' => array() );
				foreach ( $people as $i => $r ) {
					$body['data'][] = array(
						'reviewer'            => array( 'id' => (string) $i, 'name' => $r[0], 'picture' => array( 'data' => array( 'url' => 'https://example.com/a.jpg' ) ) ),
						'created_time'        => gmdate( 'Y-m-d\TH:i:sO', $now - $r[3] * DAY_IN_SECONDS ),
						'recommendation_type' => $r[1] > 3 ? 'positive' : 'negative',
						'review_text'         => $r[4],
					);
				}
			} else {
				$body = array( 'id' => '1', 'name' => 'Olive & Thyme', 'link' => 'https://www.facebook.com/1' );
			}
		} elseif ( false !== strpos( $url, 'api.yelp.com' ) ) {
			$body = array( 'reviews' => array() );
			foreach ( array_slice( $people, 0, 3 ) as $i => $r ) {
				$body['reviews'][] = array(
					'id'           => (string) $i,
					'url'          => 'https://www.yelp.com/biz/x',
					'text'         => $r[4],
					'rating'       => $r[1],
					'time_created' => gmdate( 'Y-m-d H:i:s', $now - $r[3] * DAY_IN_SECONDS ),
					'user'         => array( 'id' => (string) $i, 'profile_url' => 'https://www.yelp.com/u', 'image_url' => 'https://example.com/a.jpg', 'name' => $r[0] ),
				);
			}
		}
		if ( null === $body ) {
			return $pre;
		}
		return array(
			'headers'  => array(),
			'body'     => wp_json_encode( $body ),
			'response' => array( 'code' => $code, 'message' => 'OK' ),
			'cookies'  => array(),
			'filename' => null,
		);
	},
	10,
	3
);
