<?php
/**
 * Prints a widget. The markup and the base styles are those of the modern
 * layouts (assets/css/bizreview.css); assets/css/widget.css adds the designs.
 *
 * @package BizReview
 */

namespace ThemeAtelier\BizReview\Frontend;

use ThemeAtelier\BizReview\Core\WidgetStore;
use ThemeAtelier\BizReview\Edition\Edition;
use ThemeAtelier\BizReview\Sources\GoogleBusiness;
use ThemeAtelier\BizReview\Sources\Platforms;
use ThemeAtelier\BizReview\Sources\Registry;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- logo(), attrs() and stars() return escaped markup.

/**
 * Widget renderer.
 */
class Renderer {

	/**
	 * A saved widget.
	 *
	 * @param int $id Widget ID.
	 * @return string HTML.
	 */
	public static function widget( $id ) {
		$settings = WidgetStore::settings( (int) $id );
		if ( null === $settings ) {
			return bizreview_admin_error_notice( __( 'This review widget does not exist any more.', 'bizreview' ) );
		}
		return self::render( $settings );
	}

	/**
	 * A set of settings.
	 *
	 * @param array      $settings Settings.
	 * @param array|null $data     Reviews; null reads them from the source.
	 * @return string HTML.
	 */
	public static function render( array $settings, $data = null ) {
		$s    = WidgetSettings::sanitize( $settings );
		$data = null === $data ? Registry::fetch( $s ) : $data;
		if ( is_wp_error( $data ) ) {
			return bizreview_admin_error_notice( $data->get_error_message() );
		}
		Assets::enqueue( $s['layout'] );

		ob_start();
		$name = '' !== $s['heading'] ? $s['heading'] : $data['business']['name'];
		printf(
			'<section class="bizr bizr-w bizr--%1$s%2$s bizr-w--%3$s bizr-w--%4$s%7$s" style="%5$s" aria-label="%6$s">',
			esc_attr( $s['layout'] ),
			esc_attr( Columns::of( $s, WidgetSettings::COLUMNS )[4] > 1 ? ' bizr-w--dense' : '' ),
			esc_attr( $s['scheme'] ),
			esc_attr( $s['card_style'] ),
			esc_attr( self::css( $s ) ),
			/* translators: %s: business name. */
			esc_attr( '' !== $name ? sprintf( __( 'Reviews of %s', 'bizreview' ), $name ) : __( 'Reviews', 'bizreview' ) ),
			esc_attr( rtrim( ' ' . implode( ' ', Edition::widget_classes( $s ) ) ) )
		);
		if ( 'badge' === $s['layout'] ) {
			self::badges( $s, $data, $name );
		} else {
			echo '<div class="bizr__inner">';
			if ( $s['show_summary'] ) {
				self::summary( $s, $data, $name );
			} elseif ( '' !== $s['heading'] ) {
				echo '<h3 class="bizr-w__title">' . esc_html( $s['heading'] ) . '</h3>';
			}
			self::reviews( $s, $data );
			self::note( $s, $data );
			echo '</div>';
		}
		echo '</section>';
		return ob_get_clean();
	}

	/**
	 * Settings as CSS custom properties. Empty colors are left to the scheme.
	 *
	 * @param array $s Settings.
	 * @return string
	 */
	private static function css( array $s ) {
		$css = array(
			'--bizr-lines'  => (int) $s['lines'] > 0 ? $s['lines'] : 'none',
			'--bizr-gap'    => $s['gap'] . 'px',
			'--bizr-radius' => $s['radius'] . 'px',
			'--bizr-accent' => $s['accent_color'],
			'--bizr-star'   => $s['star_color'],
			'--bizr-card'   => $s['card_color'],
			'--bizr-text'   => $s['text_color'],
			'background'    => $s['bg_color'],
			'font-size'     => $s['font_size'] . 'px',
			'padding-block' => (int) $s['padding'] ? $s['padding'] . 'px' : '',
		);
		if ( 'badge' === $s['layout'] ) {
			$css['justify-content'] = 'center' === $s['align'] ? '' : 'flex-' . $s['align'];
			$css['gap']             = '12px';
		}
		$css += Columns::css( Columns::of( $s, WidgetSettings::COLUMNS ), '--bizr-n' );
		$out  = '';
		foreach ( $css as $property => $value ) {
			if ( '' !== $value ) {
				$out .= $property . ':' . $value . ';';
			}
		}
		return $out;
	}

	/**
	 * Header with name, average, number of reviews and button.
	 *
	 * @param array  $s    Settings.
	 * @param array  $data Data.
	 * @param string $name Title.
	 * @return void
	 */
	private static function summary( array $s, array $data, $name ) {
		$b     = $data['business'];
		$write = '' !== $b['write_url'] ? $b['write_url'] : $s['write_url'];
		echo '<header class="bizr-summary"><div class="bizr-summary__main">';
		if ( 'google' === Platforms::of( $data['provider'] ) ) {
			echo '<p class="bizr-summary__source">' . self::logo( 'google', 16 ) . self::google_credit() . '</p>';
		}
		if ( '' !== $name ) {
			echo '<h3 class="bizr-summary__name">' . self::link( $b['url'], esc_html( $name ) ) . '</h3>';
		}
		if ( ! empty( $data['parts'] ) ) {
			self::parts( $data['parts'] );
		} elseif ( $b['rating'] ) {
			echo '<div class="bizr-summary__score">';
			self::number( $b, 'span', 'bizr-summary__rating' );
			self::rating( $b );
			if ( $b['count'] ) {
				/* translators: %s: number of reviews. */
				echo '<span class="bizr-summary__count">' . esc_html( sprintf( _n( 'Based on %s review', 'Based on %s reviews', $b['count'], 'bizreview' ), number_format_i18n( $b['count'] ) ) ) . '</span>';
			}
			echo '</div>';
		}
		if ( $s['show_address'] && '' !== $b['address'] ) {
			echo '<p class="bizr-summary__meta">' . esc_html( $b['address'] ) . '</p>';
		}
		echo '</div>';
		if ( $s['write_review'] && '' !== $write ) {
			echo '<a class="bizr-btn" href="' . esc_url( $write ) . '" target="_blank" rel="noopener">' . esc_html__( 'Write a review', 'bizreview' ) . '<span class="bizr-sr"> ' . esc_html__( '(opens in a new tab)', 'bizreview' ) . '</span></a>';
		}
		echo '</header>';
	}

	/**
	 * Header of several sources: the rating of each, not an average nobody
	 * has published.
	 *
	 * @param array[] $parts Businesses.
	 * @return void
	 */
	private static function parts( array $parts ) {
		echo '<ul class="bizr-w__parts">';
		foreach ( $parts as $part ) {
			$google   = 'google' === Platforms::of( $part['provider'] );
			$platform = Platforms::of( $part['provider'] );
			$name     = Platforms::name( $platform );
			$label    = $google ? self::google_credit() : esc_html( '' !== $name && 'woocommerce' !== $platform ? $name : $part['name'] );
			echo '<li>' . self::logo( $platform, 18 ) . '<span>' . self::link( $part['url'], $label ) . '</span>';
			if ( $part['rating'] ) {
				self::number( $part, 'strong' );
				self::rating( $part );
				/* translators: %s: number of reviews. */
				echo $part['count'] ? '<span class="bizr-summary__count">' . esc_html( sprintf( _n( '%s review', '%s reviews', $part['count'], 'bizreview' ), number_format_i18n( $part['count'] ) ) ) . '</span>' : '';
			}
			echo '</li>';
		}
		echo '</ul>';
	}

	/**
	 * One badge, or one of each source.
	 *
	 * @param array  $s    Settings.
	 * @param array  $data Data.
	 * @param string $name Title.
	 * @return void
	 */
	private static function badges( array $s, array $data, $name ) {
		if ( empty( $data['parts'] ) ) {
			self::badge( $data['provider'], $data['business'], $name );
			return;
		}
		foreach ( $data['parts'] as $part ) {
			self::badge( $part['provider'], $part, '' !== $s['heading'] ? $s['heading'] : $part['name'] );
		}
	}

	/**
	 * Rating badge.
	 *
	 * @param string $provider Provider id.
	 * @param array  $b        Business.
	 * @param string $name     Title.
	 * @return void
	 */
	private static function badge( $provider, array $b, $name ) {
		$logo = self::logo( Platforms::of( $provider ), 28 );
		$html = '' !== $logo ? '<span class="bizr-badge__logo">' . $logo . '</span>' : '';
		ob_start();
		echo '<span class="bizr-badge__body"><span class="bizr-badge__title">' . esc_html( '' !== $name ? $name : __( 'Rating', 'bizreview' ) ) . '</span>';
		echo '<span class="bizr-badge__score">';
		self::number( $b, 'strong' );
		self::rating( $b );
		echo '</span><span class="bizr-badge__count">';
		/* translators: %s: number of reviews. */
		echo esc_html( sprintf( _n( '%s review', '%s reviews', $b['count'], 'bizreview' ), number_format_i18n( $b['count'] ) ) );
		echo 'google' === Platforms::of( $provider ) ? ' · ' . self::google_credit() : '';
		echo '</span></span>';
		$html .= ob_get_clean();

		echo '' !== $b['url']
			? '<a class="bizr-badge" href="' . esc_url( $b['url'] ) . '" target="_blank" rel="noopener">' . $html . '</a>'
			: '<div class="bizr-badge">' . $html . '</div>';
	}

	/**
	 * The cards in the chosen layout.
	 *
	 * @param array $s    Settings.
	 * @param array $data Data.
	 * @return void
	 */
	private static function reviews( array $s, array $data ) {
		if ( ! $data['reviews'] ) {
			echo '<p class="bizr__empty">' . esc_html__( 'No reviews to show yet.', 'bizreview' ) . '</p>';
			return;
		}
		$card = static function ( $review ) use ( $s, $data ) {
			self::card( $review, $s, $data );
		};
		if ( Edition::print_items( $s, $data['reviews'], $card ) ) {
			return;
		}
		if ( 'slider' === $s['layout'] ) {
			self::carousel( $s, $data['reviews'], $card );
			return;
		}
		echo '<div class="bizr__items" role="list">';
		array_map( $card, $data['reviews'] );
		echo '</div>';
	}

	/**
	 * A row of reviews that moves.
	 *
	 * @param array    $s       Settings.
	 * @param array    $reviews Reviews.
	 * @param callable $card    Prints one review.
	 * @return void
	 */
	public static function carousel( array $s, array $reviews, callable $card ) {
		$columns = 'slider' === $s['layout'] ? Columns::of( $s, WidgetSettings::COLUMNS ) : array( 1, 1, 1, 1, 1 );
		Carousel::render( $s, $columns, $reviews, $card, __( 'Reviews', 'bizreview' ) );
	}

	/**
	 * One review.
	 *
	 * @param array $review Review.
	 * @param array $s      Settings.
	 * @param array $data   Data.
	 * @return void
	 */
	private static function card( array $review, array $s, array $data ) {
		$review += array(
			'date'          => '',
			'title'         => '',
			'platform_name' => '',
			'platform_logo' => '',
			'url'           => '',
			'item'          => '',
			'item_url'      => '',
			'notes'         => array(),
		);
		// Reviews of combined sources carry the rules of their own platform.
		$names   = isset( $review['names'] ) ? $review['names'] : $data['rules']['names'];
		$google  = 'google' === Platforms::of( $data['provider'] ) || ( 'combined' === $data['provider'] && 'google' === $review['platform'] && ! $names );
		$name    = self::name( $review['author'], $names ? $s['name'] : 'full' );
		$full    = $name === $review['author'];
		$initial = function_exists( 'mb_substr' ) ? mb_substr( $name, 0, 1 ) : substr( $name, 0, 1 );
		$id      = 'bizr-' . wp_unique_id();

		echo '<article class="bizr-card" role="listitem">';
		echo '<header class="bizr-card__head">';
		// A photo would undo a shortened name.
		if ( 'photo' === $s['avatar'] && $full && '' !== $review['avatar'] ) {
			echo '<img class="bizr-card__avatar" src="' . esc_url( $review['avatar'] ) . '" alt="" width="44" height="44" loading="lazy" decoding="async" referrerpolicy="no-referrer" data-initial="' . esc_attr( $initial ) . '" />';
		} elseif ( 'none' !== $s['avatar'] ) {
			echo '<span class="bizr-card__avatar bizr-card__avatar--initial" aria-hidden="true">' . esc_html( $initial ) . '</span>';
		}
		echo '<div class="bizr-card__who"><p class="bizr-card__author">' . self::link( $full ? $review['author_url'] : '', esc_html( $name ), 'nofollow' ) . '</p>';
		$meta = array_filter( array_merge( array( self::date( $review, $s['date'] ), $s['show_logo'] ? $review['platform_name'] : '' ), $review['notes'] ) );
		if ( $meta ) {
			echo '<p class="bizr-card__date">' . esc_html( implode( ' · ', $meta ) ) . '</p>';
		}
		echo '</div>';
		$logo = $google || $s['show_logo'] ? self::logo( $review['platform'], 20, $review['platform_logo'] ) : '';
		if ( '' !== $logo ) {
			$where = $google ? 'Google Maps' : ( '' !== $review['platform_name'] ? $review['platform_name'] : Platforms::name( $review['platform'] ) );
			/* translators: 1: reviewer name, 2: platform, e.g. "Google Maps". */
			$label = sprintf( __( 'Read the review by %1$s on %2$s', 'bizreview' ), $name, $where );
			echo '' !== $review['url']
				? '<a class="bizr-card__source" href="' . esc_url( $review['url'] ) . '" target="_blank" rel="noopener nofollow" aria-label="' . esc_attr( $label ) . '">' . $logo . '</a>'
				: '<span class="bizr-card__source">' . $logo . '</span>';
		}
		echo '</header>';

		if ( $review['rating'] > 0 ) {
			self::rating( $review );
		}
		if ( '' !== $review['title'] ) {
			echo '<p class="bizr-w__headline">' . esc_html( $review['title'] ) . '</p>';
		}
		if ( '' !== trim( $review['text'] ) ) {
			// Without the button the text stays cut off after the last line.
			$cut = (int) $s['lines'] > 0;
			echo '<div class="bizr-card__text' . ( $cut && ! $s['read_more'] ? ' is-clamped' : '' ) . '" id="' . esc_attr( $id ) . '">' . wp_kses_post( wpautop( esc_html( trim( $review['text'] ) ) ) ) . '</div>';
			if ( $cut && $s['read_more'] && '' !== $s['more_url'] ) {
				/* translators: %s: reviewer name. */
				echo '<a class="bizr-card__more" href="' . esc_url( $s['more_url'] ) . '" data-text="' . esc_attr( $id ) . '" aria-label="' . esc_attr( sprintf( __( 'Read more of the review by %s', 'bizreview' ), $name ) ) . '" hidden>' . esc_html__( 'Read more', 'bizreview' ) . '</a>';
			} elseif ( $cut && $s['read_more'] ) {
				echo '<button type="button" class="bizr-card__more" aria-expanded="false" aria-controls="' . esc_attr( $id ) . '" hidden data-less="' . esc_attr__( 'Show less', 'bizreview' ) . '">' . esc_html__( 'Read more', 'bizreview' ) . '</button>';
			}
		}
		Edition::card_extras( $review, $s );
		if ( $s['show_item'] && '' !== $review['item'] ) {
			echo '<p class="bizr-w__item">' . self::link( $review['item_url'], esc_html( $review['item'] ), '', false ) . '</p>';
		}
		echo '</article>';
	}

	/**
	 * Name as the widget shows it.
	 *
	 * @param string $name Full name.
	 * @param string $mode full|initial|first.
	 * @return string
	 */
	public static function name( $name, $mode ) {
		$name  = trim( (string) $name );
		$parts = preg_split( '/\s+/u', $name );
		if ( 'full' === $mode || ! $parts || count( $parts ) < 2 ) {
			return $name;
		}
		if ( 'first' === $mode ) {
			return $parts[0];
		}
		$last = end( $parts );
		return $parts[0] . ' ' . ( function_exists( 'mb_substr' ) ? mb_substr( $last, 0, 1 ) : substr( $last, 0, 1 ) ) . '.';
	}

	/**
	 * Date as the widget shows it.
	 *
	 * @param array  $review Review.
	 * @param string $mode   relative|full|none.
	 * @return string
	 */
	private static function date( array $review, $mode ) {
		if ( 'none' === $mode ) {
			return '';
		}
		if ( 'full' === $mode && $review['time'] ) {
			return (string) wp_date( get_option( 'date_format' ), $review['time'] );
		}
		if ( '' !== $review['date'] ) {
			return $review['date'];
		}
		/* translators: %s: time passed, e.g. "2 weeks". */
		return $review['time'] ? sprintf( __( '%s ago', 'bizreview' ), human_time_diff( min( time(), $review['time'] ) ) ) : '';
	}

	/**
	 * A rating the way its platform shows it: its own picture, a number out
	 * of ten, or stars.
	 *
	 * @param array $item Review or business: rating (0-5), scale, rating_image.
	 * @return void
	 */
	private static function rating( array $item ) {
		if ( ! empty( $item['rating_image'] ) ) {
			/* translators: 1: rating, 2: highest rating. */
			$label = sprintf( __( 'Rated %1$s out of %2$s', 'bizreview' ), number_format_i18n( $item['rating'], 1 ), 5 );
			echo '<img class="bizr-w__rating" src="' . esc_url( $item['rating_image'] ) . '" alt="' . esc_attr( $label ) . '" height="20" loading="lazy" />';
		} elseif ( isset( $item['scale'] ) && 10 === (int) $item['scale'] ) {
			$number = number_format_i18n( $item['rating'] * 2, floor( $item['rating'] * 2 ) === round( $item['rating'] * 2, 1 ) ? 0 : 1 );
			/* translators: 1: rating, 2: highest rating. */
			echo '<span class="bizr-w__ten"><span class="bizr-sr">' . esc_html( sprintf( __( 'Rated %1$s out of %2$s', 'bizreview' ), $number, 10 ) ) . '</span><span aria-hidden="true"><b>' . esc_html( $number ) . '</b> / 10</span></span>';
		} else {
			\BizReview_Modern_Layout::stars( $item['rating'] );
		}
	}

	/**
	 * The average as a number. Left out where rating() is a number itself.
	 *
	 * @param array  $item  Business.
	 * @param string $tag   Element.
	 * @param string $class Class.
	 * @return void
	 */
	private static function number( array $item, $tag, $class = '' ) {
		if ( isset( $item['scale'] ) && 10 === (int) $item['scale'] ) {
			return;
		}
		printf( '<%1$s%2$s aria-hidden="true">%3$s</%1$s>', esc_html( $tag ), $class ? ' class="' . esc_attr( $class ) . '"' : '', esc_html( number_format_i18n( $item['rating'], 1 ) ) );
	}

	/**
	 * Text, linked when there is an address.
	 *
	 * @param string $url     Address.
	 * @param string $html    Escaped text.
	 * @param string $rel     More rel values.
	 * @param bool   $new_tab Open in a new tab.
	 * @return string
	 */
	private static function link( $url, $html, $rel = '', $new_tab = true ) {
		if ( '' === (string) $url ) {
			return $html;
		}
		return '<a href="' . esc_url( $url ) . '"' . ( $new_tab ? ' target="_blank" rel="' . esc_attr( trim( 'noopener ' . $rel ) ) . '"' : '' ) . '>' . $html . '</a>';
	}

	/**
	 * Logo of a platform.
	 *
	 * @param string $platform Platform id.
	 * @param int    $size     Size in pixels.
	 * @param string $image    The user's own logo.
	 * @return string Escaped HTML, empty without a logo.
	 */
	private static function logo( $platform, $size, $image = '' ) {
		if ( 'google' === $platform ) {
			return \BizReview_Modern_Layout::google_logo( $size );
		}
		if ( '' !== $image ) {
			return '<img src="' . esc_url( $image ) . '" alt="" height="' . (int) $size . '" />';
		}
		// The shop's own reviews need no mark.
		return 'woocommerce' === $platform ? '' : Platforms::mark( $platform, $size );
	}

	/**
	 * Google asks for this exact, untranslated text next to its content.
	 *
	 * @return string
	 */
	private static function google_credit() {
		return '<span class="bizr-gmaps" translate="no">Google Maps</span>';
	}

	/**
	 * Line under the reviews of platforms that ask to be named there.
	 *
	 * @param array $s    Settings.
	 * @param array $data Data.
	 * @return void
	 */
	private static function note( array $s, array $data ) {
		$providers = empty( $data['parts'] ) ? array( $data['provider'] ) : array_column( $data['parts'], 'provider' );
		// The key gives Google's own choice of five, the sign-in all reviews.
		if ( 'default' === $s['sort'] && in_array( GoogleBusiness::ID, $providers, true ) && ! in_array( 'google', $providers, true ) ) {
			$s['sort'] = 'newest';
		}
		$providers = array_map( array( Platforms::class, 'of' ), $providers );
		if ( in_array( 'google', $providers, true ) ) {
			self::google_note( $s );
		}
		foreach ( array_intersect( array( 'tripadvisor', 'yelp' ), $providers ) as $provider ) {
			$url = empty( $data['parts'] ) ? $data['business']['url'] : $data['parts'][ array_search( $provider, $providers, true ) ]['url'];
			/* translators: %s: platform, e.g. "Tripadvisor". */
			echo '<p class="bizr-w__note">' . sprintf( esc_html__( 'Reviews from %s', 'bizreview' ), self::link( $url, self::logo( $provider, 14 ) . ' ' . esc_html( Platforms::name( $provider ) ) ) ) . '</p>';
		}
	}

	/**
	 * Where the reviews come from and how they were chosen. Google asks for a
	 * clear description of both.
	 *
	 * @param array $s Settings.
	 * @return void
	 */
	private static function google_note( array $s ) {
		$orders = array(
			'default' => __( 'sorted by relevance', 'bizreview' ),
			'newest'  => __( 'newest first', 'bizreview' ),
			'highest' => __( 'highest rating first', 'bizreview' ),
			'lowest'  => __( 'lowest rating first', 'bizreview' ),
		);
		$parts  = array( $orders[ $s['sort'] ] );
		if ( '5' === $s['min_rating'] ) {
			$parts[] = __( 'only 5-star reviews are shown', 'bizreview' );
		} elseif ( (int) $s['min_rating'] > 1 ) {
			/* translators: %d: lowest number of stars. */
			$parts[] = sprintf( __( 'only reviews with %d or more stars are shown', 'bizreview' ), $s['min_rating'] );
		}
		if ( $s['hide_empty'] ) {
			$parts[] = __( 'reviews without text are hidden', 'bizreview' );
		}
		if ( (int) $s['min_length'] > 0 ) {
			$parts[] = __( 'short reviews are hidden', 'bizreview' );
		}
		echo '<p class="bizr-w__note">' . self::logo( 'google', 14 ) . ' '
			/* translators: %s: "Google Maps" (not translated). */
			. sprintf( esc_html__( 'Reviews from %s', 'bizreview' ), self::google_credit() )
			. esc_html( ', ' . implode( '; ', $parts ) . '.' ) . '</p>';
	}
}
