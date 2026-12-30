<?php
// Screenshot mock: copy to wp-content/mu-plugins/, take the screenshots, then delete it. All data is fictional.
defined( 'ABSPATH' ) || exit;
add_filter( 'pre_http_request', function ( $pre, $args, $url ) {
	if ( false === strpos( $url, 'places.googleapis.com' ) ) {
		return $pre;
	}
	$now     = 1765152000; // 2025-12-08.
	$reviews = array(
		array( 'Sofia Bennett', 5, '2 days ago', 2, 'We came for a birthday dinner and everything was perfect. The truffle pasta is the best I have had outside Italy, and our server remembered every allergy without being reminded. Already planning our next visit.' ),
		array( 'Marcus Lee', 5, 'a week ago', 7, 'Great brunch spot. Coffee is excellent, portions are generous and the terrace is lovely on a sunny morning.' ),
		array( 'Priya Raman', 4, '2 weeks ago', 14, 'Lovely atmosphere and friendly staff. It was busy on Saturday night so the mains took a little while, but the food was worth the wait and the lemon tart was outstanding.' ),
		array( 'Daniel Ortiz', 5, '3 weeks ago', 21, 'Booked a table for a team lunch of twelve. They handled it smoothly, the set menu was great value and nobody left hungry.' ),
		array( 'Hannah Clarke', 5, 'a month ago', 30, 'Fresh seasonal menu, great wine list and a warm welcome every time. Our favourite neighbourhood restaurant.' ),
	);
	$out = array();
	foreach ( $reviews as $i => $r ) {
		$out[] = array(
			'relativePublishTimeDescription' => $r[2],
			'rating'                         => $r[1],
			'text'                           => array( 'text' => $r[4], 'languageCode' => 'en' ),
			'authorAttribution'              => array( 'displayName' => $r[0], 'uri' => 'https://www.google.com/maps', 'photoUri' => '' ),
			'publishTime'                    => gmdate( 'Y-m-d\TH:i:s\Z', $now - $r[3] * DAY_IN_SECONDS ),
		);
	}
	$body = array(
		'id'                  => 'ChIJdemo',
		'displayName'         => array( 'text' => 'Olive & Thyme Bistro', 'languageCode' => 'en' ),
		'rating'              => 4.8,
		'userRatingCount'     => 1287,
		'googleMapsUri'       => 'https://www.google.com/maps',
		'formattedAddress'    => '12 Market Street, Springfield',
		'nationalPhoneNumber' => '(555) 010-2000',
		'iconMaskBaseUri'     => '',
		'reviews'             => $out,
	);
	return array( 'headers' => array(), 'body' => wp_json_encode( $body ), 'response' => array( 'code' => 200, 'message' => 'OK' ), 'cookies' => array(), 'filename' => null );
}, 10, 3 );
