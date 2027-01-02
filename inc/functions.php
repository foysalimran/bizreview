<?php
 /**
  * 
  * @package    BizReview - Business and google Place Review WordPress Plugin
  * @version    1.2
  * @author     ThemeAtelier
  * @Websites: https://themeatelier.net
  *
  */
  if( ! defined( 'ABSPATH' ) ) {
    die(  );
  }

/**
 * Last error reported by bizreview_google_api(), for admin notices.
 *
 * @param string|null $set Internal: store a message.
 * @return string
 */
function bizreview_last_api_error( $set = null ) {
	static $error = '';
	if ( null !== $set ) {
		$error = (string) $set;
	}
	return $error;
}

/**
 * Place details and reviews for a Place ID, using the saved API settings.
 *
 * @param string $placeid Google Place ID.
 * @return array Legacy-shaped Places result, or an empty array.
 */
function bizreview_google_api( $placeid = '' ) {

	$option = bizreview_get_options();

	$obj = new BizReview_Google_API(
		array(
			'apikey'      => $option['gookey'],
			'placeid'     => sanitize_text_field( $placeid ),
			'api_version' => $option['api_version'],
			'language'    => $option['language'],
		)
	);

	$data = $obj->get_place_data();
	bizreview_last_api_error( $obj->get_last_error() );

	return $data;
}

/**
 * Rating helper function
 *
 *
 */

function bizreview_star_review( $rating ) {

    $rating = (float) $rating;

    // Screen readers get the rating as text; the icons are decorative.
    echo '<span class="bizr-sr">' . esc_html( sprintf( /* translators: %s: star rating, e.g. 4.5. */ __( 'Rated %s out of 5', 'bizreview' ), number_format_i18n( $rating, 1 ) ) ) . '</span>';

    for ( $i = 1; $i <= 5; $i++ ) {
      if ( $rating >= $i ) {
         echo '<i class="fas fa-star" aria-hidden="true"></i>';
      } elseif ( $rating > $i - 1 ) {
         echo '<i class="fas fa-star-half-alt" aria-hidden="true"></i>';
      } else {
         echo '<i class="far fa-star" aria-hidden="true"></i>';
      }
    }

}

/**
 * Google Place info
 *
 *
 */

function bizreview_place_info( $data ) {

  ?>
  <div class="col-sm-12 text-center">
    <div class="place-info p-20px m-50px-b">
        <?php 
        if( !empty( $data['icon'] ) ):
        ?>
        <img src="<?php echo esc_url( $data['icon'] ); ?>" alt="" loading="lazy" />
        <?php
        endif; 
        //
        if( !empty( $data['name'] ) ):
        ?>
       <h4><a href="<?php echo esc_url( $data['url'] ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $data['name'] ); ?></a></h4>
       <?php
        endif;
       //
       if( !empty( $data['formatted_address'] ) ):
       ?>
       <p><?php echo esc_html( $data['formatted_address'] ); ?></p>
       <?php 
        endif;
        //
        if( !empty( $data['formatted_phone_number'] ) ):
       ?>
       <p><?php echo esc_html( $data['formatted_phone_number'] ); ?></p>
       <?php 
        endif;

        //
        if( ! empty( $data['rating'] ) ) {

          echo '<div class="color-google">';
            echo '<strong>'.esc_html( $data['rating'] ).'</strong> ';
            bizreview_star_review( esc_html( $data['rating'] ) );
          echo '</div>';
        }

        //
        if( !empty( $data['user_ratings_total'] ) ):
       ?>
       <p><?php echo sprintf( /* translators: %s: number of reviews. */ esc_html__( 'Based on %s reviews', 'bizreview' ), esc_html( $data['user_ratings_total'] ) );  ?></p>

       <?php
        endif;          
       ?>
      <div class="powered-by color-google">
        <p><strong><?php esc_html_e( 'Powered by google.', 'bizreview' ); ?></strong></p>
      </div>
    </div>
  </div>
  <?php

}

/**
 * Widget Google Place info
 *
 *
 */

function bizreview_widget_google_place_info( $data ) {

  ?>
  <div class="widget-place-info text-center single-wreview-item p-15px">
      <?php 
      if( !empty( $data['icon'] ) ):
      ?>
      <img src="<?php echo esc_url( $data['icon'] ); ?>" alt="" loading="lazy" />
      <?php
      endif;
      //
      if( !empty( $data['name'] ) ):
      ?>
     <h4><a href="<?php echo esc_url( $data['url'] ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $data['name'] ); ?></a></h4>
     <?php
      endif;
     //
     if( !empty( $data['formatted_address'] ) ):
     ?>
     <p><?php echo esc_html__( 'Address: ', 'bizreview' ).esc_html( $data['formatted_address'] ); ?></p>
     <?php 
      endif;
      //
      if( !empty( $data['formatted_phone_number'] ) ):
     ?>
     <p><?php echo esc_html__( 'Phone Number: ', 'bizreview' ).esc_html( $data['formatted_phone_number'] ); ?></p>
     <?php 
      endif;
     ?>
     
     <?php
     //
     if( ! empty( $data['rating'] ) ) {
        echo '<div class="widget-rating color-google">';
          echo '<strong>' . esc_html( $data['rating'] ) . '</strong> ';
          bizreview_star_review( $data['rating'] );
        echo '</div>';
     }
       
      //
      if( !empty( $data['user_ratings_total'] ) ):             
     ?>
     <p><?php echo sprintf( /* translators: %s: number of reviews. */ esc_html__( 'Based on %s reviews', 'bizreview' ), esc_html( $data['user_ratings_total'] ) );  ?></p>
      <?php 
      endif;
      ?>
  </div>
  <?php

}

/**
 * Google Review Templates init
 *
 *
 */

function bizreview_google_review_template_init( $args ) {

  $style = isset( $args['atts']['style'] ) ? (string) $args['atts']['style'] : '1';

  // Modern layouts (1.6.0+).
  if ( bizreview_is_modern_style( $style ) ) {
    BizReview_Modern_Layout::render( $args['data'], $args['atts'] );
    return;
  }

  $reviewObj = new Google_Review_Template( $args );
  $method    = 'biz_google_review_template_s' . absint( $style );

  if ( absint( $style ) >= 1 && absint( $style ) <= 14 && method_exists( $reviewObj, $method ) ) {
    $reviewObj->$method();
  } else {
    $reviewObj->biz_google_review_template_s1();
  }

}

/**
 * "Google Maps" credit. Google asks for this exact, untranslated text.
 *
 * @return string HTML.
 */
function bizreview_google_maps_credit() {
	return '<span class="bizr-gmaps" translate="no">Google Maps</span>';
}

/**
 * Layouts available for Google reviews: the 14 original styles plus the
 * modern layouts added in 1.6.0.
 *
 * @return array style value => label
 */
function bizreview_styles() {
	$styles = array(
		'grid'    => __( 'Modern Grid', 'bizreview' ),
		'slider'  => __( 'Modern Slider', 'bizreview' ),
		'list'    => __( 'Modern List', 'bizreview' ),
		'masonry' => __( 'Modern Masonry', 'bizreview' ),
		'badge'   => __( 'Rating badge', 'bizreview' ),
	);
	$classic = array(
		'1'  => __( 'Style 1 (Grid)', 'bizreview' ),
		'2'  => __( 'Style 2 (Grid)', 'bizreview' ),
		'3'  => __( 'Style 3 (Grid)', 'bizreview' ),
		'4'  => __( 'Style 4 (Grid)', 'bizreview' ),
		'5'  => __( 'Style 5 (Grid)', 'bizreview' ),
		'6'  => __( 'Style 6 (Grid)', 'bizreview' ),
		'7'  => __( 'Style 7 (Grid)', 'bizreview' ),
		'8'  => __( 'Style 8 (Masonry)', 'bizreview' ),
		'9'  => __( 'Style 9 (Slider)', 'bizreview' ),
		'10' => __( 'Style 10 (Slider)', 'bizreview' ),
		'11' => __( 'Style 11 (Slider)', 'bizreview' ),
		'12' => __( 'Style 12 (Slider)', 'bizreview' ),
		'13' => __( 'Style 13 (Slider)', 'bizreview' ),
		'14' => __( 'Style 14 (Slider)', 'bizreview' ),
	);
	return $styles + $classic;
}

/**
 * Whether a style value is one of the modern layouts.
 *
 * @param string $style Style value.
 * @return bool
 */
function bizreview_is_modern_style( $style ) {
	return in_array( (string) $style, array( 'grid', 'slider', 'list', 'masonry', 'badge' ), true );
}

/**
 * Default attributes shared by the shortcode, block and Elementor widget.
 *
 * The first eight are the original 1.x attributes with unchanged defaults.
 *
 * @return array
 */
function bizreview_shortcode_defaults() {
	return array(
		'style'          => '1',
		'place_id'       => '',
		'place_info'     => 'show',
		'max_rows'       => 5,
		'min_rating'     => '1',
		'padding_top'    => '50',
		'padding_bottom' => '50',
		'bg_color'       => '#fff',
		// 1.6.0 – all styles.
		'sort'           => 'default', // default|newest|highest|lowest.
		'hide_empty'     => 'no',      // yes = skip reviews without text.
		// 1.6.0 – modern layouts.
		'columns'        => '3',
		'lines'          => '5',       // Lines of text before "Read more".
		'write_review'   => 'show',
		'show_date'      => 'show',
		'autoplay'       => 'no',
		'accent_color'   => '',
		'card_color'     => '',
		'text_color'     => '',
		'radius'         => '',
	);
}

/**
 * Validate a CSS colour from a shortcode attribute.
 *
 * Accepts hex, rgb()/rgba(), hsl()/hsla() and keywords such as "transparent".
 *
 * @param string $color    Raw value.
 * @param string $fallback Returned when the value is not a colour.
 * @return string
 */
function bizreview_sanitize_css_color( $color, $fallback = '' ) {
	$color = trim( (string) $color );
	if ( preg_match( '/^(#[0-9a-f]{3,8}|(rgb|hsl)a?\(\s*[0-9.,%\s\/deg]+\)|[a-z]{3,20})$/i', $color ) ) {
		return $color;
	}
	return $fallback;
}

/**
 * Fill in defaults and validate every attribute.
 *
 * @param array $atts Raw attributes (shortcode, block or Elementor settings).
 * @return array
 */
function bizreview_normalize_atts( $atts ) {
	$atts = shortcode_atts( bizreview_shortcode_defaults(), (array) $atts, 'bizr_google_place' );

	$style         = (string) $atts['style'];
	$atts['style'] = array_key_exists( $style, bizreview_styles() ) ? $style : '1';

	$atts['place_id']       = sanitize_text_field( $atts['place_id'] );
	$atts['place_info']     = ( 'hide' === $atts['place_info'] || '' === $atts['place_info'] ) ? 'hide' : 'show';
	$atts['max_rows']       = max( 1, absint( $atts['max_rows'] ) );
	$atts['min_rating']     = (string) max( 1, min( 5, absint( $atts['min_rating'] ) ) );
	$atts['padding_top']    = (string) absint( $atts['padding_top'] );
	$atts['padding_bottom'] = (string) absint( $atts['padding_bottom'] );
	$atts['bg_color']       = bizreview_sanitize_css_color( $atts['bg_color'], '#fff' );

	$atts['sort']         = in_array( $atts['sort'], array( 'default', 'newest', 'highest', 'lowest' ), true ) ? $atts['sort'] : 'default';
	$atts['hide_empty']   = in_array( $atts['hide_empty'], array( 'yes', '1', 'true', true ), true ) ? 'yes' : 'no';
	$atts['columns']      = (string) max( 1, min( 4, absint( $atts['columns'] ) ? absint( $atts['columns'] ) : 3 ) );
	$atts['lines']        = (string) min( 20, absint( $atts['lines'] ) );
	$atts['write_review'] = ( 'hide' === $atts['write_review'] || '' === $atts['write_review'] ) ? 'hide' : 'show';
	$atts['show_date']    = ( 'hide' === $atts['show_date'] || '' === $atts['show_date'] ) ? 'hide' : 'show';
	$atts['autoplay']     = in_array( $atts['autoplay'], array( 'yes', '1', 'true', true ), true ) ? 'yes' : 'no';
	$atts['accent_color'] = bizreview_sanitize_css_color( $atts['accent_color'] );
	$atts['card_color']   = bizreview_sanitize_css_color( $atts['card_color'] );
	$atts['text_color']   = bizreview_sanitize_css_color( $atts['text_color'] );
	$atts['radius']       = '' === (string) $atts['radius'] ? '' : (string) min( 40, absint( $atts['radius'] ) );

	return $atts;
}

/**
 * Apply sorting and the "hide empty" filter to the review list.
 *
 * With the default attributes the reviews are returned unchanged, in the
 * order Google sent them.
 *
 * @param array $data Places result.
 * @param array $atts Normalized attributes.
 * @return array
 */
function bizreview_prepare_reviews( $data, $atts ) {
	if ( empty( $data['reviews'] ) || ! is_array( $data['reviews'] ) ) {
		return $data;
	}
	$reviews = $data['reviews'];

	if ( 'yes' === $atts['hide_empty'] ) {
		$reviews = array_filter(
			$reviews,
			function ( $review ) {
				return isset( $review['text'] ) && '' !== trim( (string) $review['text'] );
			}
		);
	}

	if ( 'default' !== $atts['sort'] ) {
		$sort = $atts['sort'];
		usort(
			$reviews,
			function ( $a, $b ) use ( $sort ) {
				$time = ( isset( $b['time'] ) ? (int) $b['time'] : 0 ) <=> ( isset( $a['time'] ) ? (int) $a['time'] : 0 );
				if ( 'newest' === $sort ) {
					return $time;
				}
				$ra = isset( $a['rating'] ) ? (float) $a['rating'] : 0;
				$rb = isset( $b['rating'] ) ? (float) $b['rating'] : 0;
				$by = ( 'highest' === $sort ) ? ( $rb <=> $ra ) : ( $ra <=> $rb );
				return 0 !== $by ? $by : $time;
			}
		);
	}

	$data['reviews'] = array_values( $reviews );
	return $data;
}

/**
 * Render Google reviews. Shared by the shortcode, the block and Elementor.
 *
 * @param array $atts Raw attributes.
 * @return string HTML.
 */
function bizreview_render_google_reviews( $atts ) {
	$atts = bizreview_normalize_atts( $atts );

	$place_id = '' !== $atts['place_id'] ? $atts['place_id'] : bizreview_get_option( 'gplaceid' );
	$data     = bizreview_google_api( $place_id );

	if ( empty( $data ) ) {
		return bizreview_admin_error_notice( bizreview_last_api_error() );
	}

	$data = bizreview_prepare_reviews( $data, $atts );

	bizreview_enqueue_style_assets( $atts['style'] );

	ob_start();
	bizreview_google_review_template_init(
		array(
			'data' => $data,
			'atts' => $atts,
		)
	);
	return ob_get_clean();
}

/**
 * Explain why no reviews are shown – to administrators only. Visitors see
 * nothing, as before.
 *
 * @param string $message Error message.
 * @return string
 */
function bizreview_admin_error_notice( $message ) {
	if ( ! current_user_can( 'manage_options' ) ) {
		return '';
	}
	$settings = admin_url( 'admin.php?page=bizreview-setting-admin#admin_greview' );
	return sprintf(
		'<div class="bizr-admin-notice" role="note" style="padding:12px 16px;border:1px solid #f0b849;border-left-width:4px;background:#fff8e5;color:#1e1e1e;font:14px/1.5 sans-serif;margin:1em 0;"><strong>%1$s</strong> %2$s <a href="%3$s">%4$s</a><br><small>%5$s</small></div>',
		esc_html__( 'BizReview:', 'bizreview' ),
		esc_html( $message ? $message : __( 'Google returned no data for this place.', 'bizreview' ) ),
		esc_url( $settings ),
		esc_html__( 'Check the settings', 'bizreview' ),
		esc_html__( 'Only administrators see this message.', 'bizreview' )
	);
}
