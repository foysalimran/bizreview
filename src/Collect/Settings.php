<?php
/**
 * Options of the screens that collect reviews. One option holds all of them.
 *
 * @package BizReview
 */

namespace ThemeAtelier\BizReview\Collect;

use ThemeAtelier\BizReview\Admin\Schema\SchemaRegistry;
use ThemeAtelier\BizReview\Edition\Edition;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Collect settings.
 */
class Settings {

	const OPTION = 'bizreview_collect';

	/**
	 * Texts that cannot be empty: emptied ones go back to the default.
	 */
	const NEEDED = array( 'form_button', 'form_thanks', 'mail_subject', 'mail_text', 'mail_button' );

	/**
	 * Fields. `panel` is the tab.
	 *
	 * @return array[]
	 */
	public static function fields() {
		$toggle = static function ( $id, $title, $initial ) {
			return array(
				'id'      => $id,
				'type'    => 'switcher',
				'title'   => $title,
				'default' => $initial,
			);
		};
		$text   = static function ( $id, $title, $initial, array $more = array() ) {
			return $more + array(
				'id'      => $id,
				'type'    => 'text',
				'title'   => $title,
				'default' => $initial,
			);
		};
		$lists  = array(
			'form'    => array_merge(
				array(
					$text( 'form_title', __( 'Title', 'bizreview' ), __( 'Leave a review', 'bizreview' ) ),
					$text( 'form_intro', __( 'Text above the form', 'bizreview' ), '' ),
					$text( 'form_button', __( 'Button', 'bizreview' ), __( 'Send review', 'bizreview' ) ),
					$text( 'form_thanks', __( 'Message after sending', 'bizreview' ), __( 'Thank you! Your review has been sent.', 'bizreview' ) ),
					$text( 'form_consent', __( 'Consent checkbox', 'bizreview' ), __( 'I agree that my name and review are published on this website.', 'bizreview' ) ),
					$toggle( 'form_email', __( 'Ask for an email address', 'bizreview' ), '1' ),
					array(
						'id'         => 'form_email_need',
						'type'       => 'switcher',
						'title'      => __( 'The email address is required', 'bizreview' ),
						'default'    => '',
						'dependency' => array( 'form_email', '==', '1' ),
					),
					$toggle( 'form_moderate', __( 'I check reviews before they appear', 'bizreview' ), '1' ),
					$toggle( 'form_notify', __( 'Email me about new reviews', 'bizreview' ), '1' ),
					$text(
						'form_page',
						__( 'Page with the form', 'bizreview' ),
						'',
						array(
							'type'        => 'url',
							'placeholder' => 'https://',
						)
					),
					$text(
						'after_link',
						__( 'Link to a public profile after sending', 'bizreview' ),
						'',
						array(
							'type'        => 'url',
							'placeholder' => 'https://',
						)
					),
				),
				Edition::collect_fields( 'form' )
			),
			'request' => array_merge(
				array(
					$text( 'mail_subject', __( 'Subject', 'bizreview' ), __( 'How was {site}?', 'bizreview' ) ),
					$text(
						'mail_text',
						__( 'Message', 'bizreview' ),
						/* translators: keep {name} and {site} as they are. */
						__( "Hi {name},\n\nthank you for choosing {site}. Would you tell others how it was? It takes about a minute.", 'bizreview' ),
						array(
							'type' => 'textarea',
							'rows' => 6,
						)
					),
					$text( 'mail_button', __( 'Button', 'bizreview' ), __( 'Write a review', 'bizreview' ) ),
				),
				Edition::collect_fields( 'request' )
			),
			'shop'    => Edition::collect_fields( 'shop' ),
		);
		$fields = array();
		foreach ( $lists as $panel => $list ) {
			foreach ( SchemaRegistry::explain( $list, self::hints() ) as $field ) {
				$fields[] = $field + array( 'panel' => $panel );
			}
		}
		return $fields;
	}

	/**
	 * Explanations below the titles, by field id.
	 *
	 * @return array
	 */
	private static function hints() {
		return array(
			'form_title'      => __( 'Shown above the form. Empty shows no title.', 'bizreview' ),
			'form_intro'      => __( 'A few words to your customers.', 'bizreview' ),
			'form_button'     => __( 'Text on the button that sends the review. Empty uses the standard text.', 'bizreview' ),
			'form_thanks'     => __( 'Replaces the form when the review has been sent. Empty uses the standard text.', 'bizreview' ),
			'form_consent'    => __( 'Text next to the checkbox. Empty shows no checkbox.', 'bizreview' ),
			'form_email'      => __( 'Only you see the address. It is never published.', 'bizreview' ),
			'form_email_need' => __( 'A review cannot be sent without it.', 'bizreview' ),
			'form_moderate'   => __( 'New reviews wait for you. Otherwise they appear at once.', 'bizreview' ),
			'form_notify'     => __( 'Sent to the administration address of your site.', 'bizreview' ),
			'form_page'       => __( 'Address of the page. Review links and emails lead there.', 'bizreview' ),
			'after_link'      => __( 'For example your Google review link. Everyone sees it, whatever the rating: platforms forbid asking only happy customers.', 'bizreview' ),
			'mail_subject'    => __( '{site} becomes the name of your site.', 'bizreview' ),
			'mail_text'       => __( '{name} and {site} are replaced.', 'bizreview' ),
			'mail_button'     => __( 'Text on the button that opens the review page.', 'bizreview' ),
		);
	}

	/**
	 * Every setting.
	 *
	 * @return array
	 */
	public static function all() {
		$stored   = get_option( self::OPTION, array() );
		$defaults = array_column( SchemaRegistry::by_id( self::fields() ), 'default', 'id' );
		$values   = ( is_array( $stored ) ? $stored : array() ) + $defaults;
		foreach ( self::NEEDED as $id ) {
			if ( '' === trim( (string) $values[ $id ] ) ) {
				$values[ $id ] = $defaults[ $id ];
			}
		}
		return $values;
	}

	/**
	 * One setting.
	 *
	 * @param string $id Id.
	 * @return string
	 */
	public static function get( $id ) {
		$all = self::all();
		return isset( $all[ $id ] ) ? (string) $all[ $id ] : '';
	}

	/**
	 * Save submitted values. Values of the other edition stay.
	 *
	 * @param array $values Values.
	 * @return array Every setting.
	 */
	public static function save( array $values ) {
		$new = self::all();
		foreach ( SchemaRegistry::by_id( self::fields() ) as $id => $field ) {
			if ( isset( $values[ $id ] ) ) {
				$new[ $id ] = 'textarea' === $field['type'] ? sanitize_textarea_field( (string) $values[ $id ] ) : SchemaRegistry::sanitize( $field, $values[ $id ] );
			}
		}
		update_option( self::OPTION, $new );
		return self::all();
	}
}
