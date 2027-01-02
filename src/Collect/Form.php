<?php
/**
 * Review form for visitors: [bizreview_form] and the "Review form" block.
 *
 * It works on cached pages, so there is no nonce in it: a hidden field, a
 * minimum time and a limit per visitor keep robots away, and reviews wait for
 * approval unless the owner decides otherwise.
 *
 * @package BizReview
 */

namespace ThemeAtelier\BizReview\Collect;

use ThemeAtelier\BizReview\Core\OwnReviews;
use ThemeAtelier\BizReview\Edition\Edition;
use ThemeAtelier\BizReview\Frontend\Blocks;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Public form.
 */
class Form {

	const TAG    = 'bizreview_form';
	const HANDLE = 'bizreview-form';
	const EMAIL  = '_bizreview_email';
	const LIMIT  = 5;

	/**
	 * Hook in.
	 *
	 * @return void
	 */
	public static function init() {
		add_shortcode( self::TAG, array( __CLASS__, 'render' ) );
		add_action( 'init', array( __CLASS__, 'register' ) );
		add_action(
			'rest_api_init',
			static function () {
				register_rest_route(
					'bizreview/v1',
					'/submit',
					array(
						'methods'             => 'POST',
						'callback'            => array( __CLASS__, 'submit' ),
						'permission_callback' => '__return_true',
					)
				);
			}
		);
	}

	/**
	 * Register the block and the assets.
	 *
	 * @return void
	 */
	public static function register() {
		wp_register_style( self::HANDLE, BIZREVIEW_DIR_URL . 'assets/css/form.css', array(), BIZREVIEW_VERSION );
		wp_register_script( self::HANDLE, BIZREVIEW_DIR_URL . 'assets/js/form.js', array(), BIZREVIEW_VERSION, true );
		Blocks::script( 'form', 'bizreview-form-block' );
		register_block_type(
			BIZREVIEW_DIR_PATH . 'view/blocks/form/',
			array(
				'render_callback' => static function () {
					return '<div ' . get_block_wrapper_attributes() . '>' . self::render() . '</div>';
				},
			)
		);
	}

	/**
	 * Print the form.
	 *
	 * @return string
	 */
	public static function render() {
		wp_enqueue_style( self::HANDLE );
		wp_enqueue_script( self::HANDLE );
		$s  = Settings::all();
		$id = wp_unique_id( 'bizr-form-' );

		ob_start();
		echo '<form class="bizr-form" method="post" data-url="' . esc_url( rest_url( 'bizreview/v1/submit' ) ) . '" data-failed="' . esc_attr__( 'Your review could not be sent. Please try again later.', 'bizreview' ) . '">';
		if ( '' !== $s['form_title'] ) {
			echo '<h3 class="bizr-form__title">' . esc_html( $s['form_title'] ) . '</h3>';
		}
		if ( '' !== $s['form_intro'] ) {
			echo '<p>' . esc_html( $s['form_intro'] ) . '</p>';
		}
		echo '<noscript><p>' . esc_html__( 'Please turn on JavaScript to send a review.', 'bizreview' ) . '</p></noscript>';
		self::stars( $id, 'rating' );
		echo '<p class="bizr-form__row"><label for="' . esc_attr( $id ) . '-text">' . esc_html__( 'Your review', 'bizreview' ) . '</label><textarea id="' . esc_attr( $id ) . '-text" name="text" rows="5" maxlength="5000" required></textarea></p>';
		echo '<p class="bizr-form__row"><label for="' . esc_attr( $id ) . '-name">' . esc_html__( 'Your name', 'bizreview' ) . '</label><input id="' . esc_attr( $id ) . '-name" name="name" type="text" maxlength="100" autocomplete="name" required /></p>';
		if ( $s['form_email'] ) {
			$need = (bool) $s['form_email_need'];
			echo '<p class="bizr-form__row"><label for="' . esc_attr( $id ) . '-email">' . esc_html( $need ? __( 'Your email address (not published)', 'bizreview' ) : __( 'Your email address (optional, not published)', 'bizreview' ) ) . '</label><input id="' . esc_attr( $id ) . '-email" name="email" type="email" maxlength="190" autocomplete="email"' . ( $need ? ' required' : '' ) . ' /></p>';
		}
		Edition::form_fields( $id );
		if ( '' !== $s['form_consent'] ) {
			echo '<p class="bizr-form__check"><label><input type="checkbox" name="consent" value="1" required /> <span>' . esc_html( $s['form_consent'] ) . '</span></label></p>';
		}
		echo '<p class="bizr-form__trap" aria-hidden="true"><label>' . esc_html__( 'Leave this empty', 'bizreview' ) . ' <input type="text" name="website" tabindex="-1" autocomplete="off" /></label></p>';
		echo '<p class="bizr-form__error" role="alert" hidden></p>';
		echo '<button type="submit" class="bizr-form__send">' . esc_html( $s['form_button'] ) . '</button>';
		echo '</form>';
		return ob_get_clean();
	}

	/**
	 * Star rating as radio buttons, usable with keyboard and screen reader.
	 *
	 * @param string $id       Prefix for ids.
	 * @param string $name     Field name.
	 * @param bool   $required Whether a rating must be chosen.
	 * @return void
	 */
	public static function stars( $id, $name, $required = true ) {
		echo '<fieldset class="bizr-form__stars"><legend>' . esc_html__( 'Your rating', 'bizreview' ) . '</legend><span>';
		// Five first: CSS can only color what follows the chosen star.
		for ( $n = 5; $n >= 1; $n-- ) {
			/* translators: %d: number of stars. */
			$label = sprintf( _n( '%d star', '%d stars', $n, 'bizreview' ), $n );
			printf(
				'<input type="radio" id="%1$s-%2$s-%3$d" name="%4$s" value="%3$d"%5$s /><label for="%1$s-%2$s-%3$d" title="%6$s"><span class="bizr-form__sr">%6$s</span></label>',
				esc_attr( $id ),
				esc_attr( sanitize_html_class( str_replace( array( '[', ']' ), '-', $name ) ) ),
				(int) $n,
				esc_attr( $name ),
				$required ? ' required' : '',
				esc_html( $label )
			);
		}
		echo '</span></fieldset>';
	}

	/**
	 * Answer for the visitor.
	 *
	 * @param string $message Message.
	 * @param int    $status  HTTP status.
	 * @return \WP_Error
	 */
	private static function refuse( $message, $status = 400 ) {
		return new \WP_Error( 'bizreview_form', $message, array( 'status' => $status ) );
	}

	/**
	 * Count this visitor's attempts of the last hour. Only a hash is kept.
	 *
	 * @param string $what What is counted.
	 * @param int    $max  Highest number.
	 * @return bool False when there were too many.
	 */
	public static function allow( $what, $max ) {
		$ip  = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		$key = 'bizreview_try_' . substr( wp_hash( $what . '|' . $ip ), 0, 20 );
		$n   = (int) get_transient( $key );
		if ( $n >= $max ) {
			return false;
		}
		set_transient( $key, $n + 1, HOUR_IN_SECONDS );
		return true;
	}

	/**
	 * Save a review.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return array|\WP_Error
	 */
	public static function submit( $request ) {
		$s      = Settings::all();
		$get    = static function ( $key ) use ( $request ) {
			$value = $request->get_param( $key );
			return is_scalar( $value ) ? trim( (string) $value ) : '';
		};
		$thanks = array(
			'message' => $s['form_thanks'],
			'link'    => $s['after_link'],
			'label'   => '' !== $s['after_link'] ? __( 'Share it publicly too', 'bizreview' ) : '',
		);
		// A robot is told that everything went well.
		if ( '' !== $get( 'website' ) || (int) $get( 'time' ) < 3 ) {
			return $thanks;
		}
		$name   = sanitize_text_field( $get( 'name' ) );
		$text   = sanitize_textarea_field( $get( 'text' ) );
		$email  = sanitize_email( $get( 'email' ) );
		$rating = (int) $get( 'rating' );
		if ( $rating < 1 || $rating > 5 ) {
			return self::refuse( __( 'Please choose a rating.', 'bizreview' ) );
		}
		if ( '' === $name || '' === $text ) {
			return self::refuse( __( 'Please enter your name and your review.', 'bizreview' ) );
		}
		if ( strlen( $name ) > 400 || strlen( $text ) > 20000 ) {
			return self::refuse( __( 'The text is too long.', 'bizreview' ) );
		}
		if ( $s['form_email'] && ( ( $s['form_email_need'] && '' === $email ) || ( '' !== $get( 'email' ) && ! is_email( $email ) ) ) ) {
			return self::refuse( __( 'Please enter a valid email address.', 'bizreview' ) );
		}
		if ( '' !== $s['form_consent'] && ! $get( 'consent' ) ) {
			return self::refuse( __( 'Please agree to the publication.', 'bizreview' ) );
		}
		$check = Edition::form_check( $request );
		if ( is_wp_error( $check ) ) {
			return self::refuse( $check->get_error_message() );
		}
		if ( ! self::allow( 'form', self::LIMIT ) ) {
			return self::refuse( __( 'You have sent several reviews already. Please try again later.', 'bizreview' ), 429 );
		}

		$ip    = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		$agent = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';
		// The site's own list of disallowed words, and links, always need a look.
		$doubt = wp_check_comment_disallowed_list( $name, $email, '', $text, $ip, $agent ) || preg_match( '#https?://|www\.#i', $text . $name );
		$meta  = array(
			OwnReviews::PREFIX . 'reviewer_name' => $name,
			OwnReviews::PREFIX . 'review_rating' => (string) $rating,
			OwnReviews::PREFIX . 'content'       => $text,
			OwnReviews::PREFIX . 'reviewer_date' => wp_date( 'Y-m-d' ),
			'_bizreview_form'                    => '1',
		);
		if ( $s['form_email'] && '' !== $email ) {
			$meta[ self::EMAIL ] = $email;
		}
		$id = wp_insert_post(
			wp_slash(
				array(
					'post_type'   => OwnReviews::TYPE,
					'post_title'  => $name,
					'post_status' => $s['form_moderate'] || $doubt ? 'pending' : 'publish',
					'meta_input'  => $meta,
				)
			),
			true
		);
		if ( is_wp_error( $id ) ) {
			return self::refuse( __( 'Your review could not be sent. Please try again later.', 'bizreview' ), 500 );
		}
		Edition::form_saved( $id, $request );

		if ( $s['form_notify'] ) {
			wp_mail(
				get_option( 'admin_email' ),
				/* translators: 1: site name, 2: number of stars. */
				sprintf( __( '[%1$s] New review with %2$d stars', 'bizreview' ), wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ), $rating ),
				$name . "\n\n" . $text . "\n\n" . admin_url( 'admin.php?page=bizreview-setting-admin#/reviews' . ( 'pending' === get_post_status( $id ) ? '?view=waiting' : '' ) )
			);
		}
		return $thanks;
	}
}
