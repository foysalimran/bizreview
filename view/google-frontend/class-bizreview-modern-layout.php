<?php
/**
 * Modern review layouts: grid, slider, list, masonry and rating badge.
 *
 * Semantic, accessible markup styled by assets/css/bizreview.css through CSS
 * custom properties, with no icon fonts, jQuery or carousel library.
 *
 * @package BizReview
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class BizReview_Modern_Layout {

	/**
	 * Output a layout.
	 *
	 * @param array $data Places result (legacy shape).
	 * @param array $atts Normalized attributes.
	 * @return void
	 */
	public static function render( $data, $atts ) {
		$style = $atts['style'];

		$vars = array(
			'--bizr-lines'    => $atts['lines'] ? $atts['lines'] : 'none',
			'--bizr-accent'   => $atts['accent_color'],
			'--bizr-card'     => $atts['card_color'],
			'--bizr-text'     => $atts['text_color'],
			'--bizr-radius'   => '' !== $atts['radius'] ? $atts['radius'] . 'px' : '',
			'padding-top'     => $atts['padding_top'] . 'px',
			'padding-bottom'  => $atts['padding_bottom'] . 'px',
			'background'      => $atts['bg_color'],
		);
		$css  = '';
		foreach ( $vars as $prop => $value ) {
			if ( '' !== (string) $value ) {
				$css .= $prop . ':' . $value . ';';
			}
		}

		$name = isset( $data['name'] ) ? $data['name'] : '';

		printf(
			'<section class="bizr bizr--%1$s bizr--cols-%4$s" style="%2$s" aria-label="%3$s">',
			esc_attr( $style ),
			esc_attr( $css ),
			/* translators: %s: business name. */
			esc_attr( $name ? sprintf( __( 'Google reviews of %s', 'bizreview' ), $name ) : __( 'Google reviews', 'bizreview' ) ),
			esc_attr( $atts['columns'] )
		);

		if ( 'badge' === $style ) {
			self::badge( $data, $atts );
			echo '</section>';
			return;
		}

		echo '<div class="bizr__inner">';

		if ( 'show' === $atts['place_info'] ) {
			self::summary( $data, $atts );
		}

		$reviews = self::visible_reviews( $data, $atts );

		if ( empty( $reviews ) ) {
			echo '<p class="bizr__empty">' . esc_html__( 'No reviews to show yet.', 'bizreview' ) . '</p>';
		} elseif ( 'slider' === $style ) {
			self::slider( $reviews, $atts );
		} else {
			echo '<div class="bizr__items" role="list">';
			foreach ( $reviews as $review ) {
				self::card( $review, $atts, 'listitem' );
			}
			echo '</div>';
		}

		if ( 'show' !== $atts['place_info'] ) {
			echo '<p class="bizr__attribution">' . self::google_logo() . esc_html__( 'Reviews from Google', 'bizreview' ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG markup.
		}

		echo '</div></section>';
	}

	/**
	 * Reviews after max_rows and min_rating, matching the classic styles
	 * (the first max_rows reviews, then the rating filter).
	 *
	 * @param array $data Places result.
	 * @param array $atts Attributes.
	 * @return array
	 */
	private static function visible_reviews( $data, $atts ) {
		if ( empty( $data['reviews'] ) ) {
			return array();
		}
		$reviews = array_slice( $data['reviews'], 0, absint( $atts['max_rows'] ) );
		return array_values(
			array_filter(
				$reviews,
				function ( $review ) use ( $atts ) {
					return isset( $review['rating'] ) && (float) $review['rating'] >= (float) $atts['min_rating'];
				}
			)
		);
	}

	/**
	 * Business summary: name, average rating, review count, call to action.
	 *
	 * @param array $data Places result.
	 * @param array $atts Attributes.
	 * @return void
	 */
	private static function summary( $data, $atts ) {
		$rating = isset( $data['rating'] ) ? (float) $data['rating'] : 0;
		$count  = isset( $data['user_ratings_total'] ) ? (int) $data['user_ratings_total'] : 0;
		?>
		<header class="bizr-summary">
			<div class="bizr-summary__main">
				<p class="bizr-summary__source"><?php echo self::google_logo(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG markup. ?><?php esc_html_e( 'Google Reviews', 'bizreview' ); ?></p>
				<?php if ( ! empty( $data['name'] ) ) : ?>
					<h3 class="bizr-summary__name">
						<?php if ( ! empty( $data['url'] ) ) : ?>
							<a href="<?php echo esc_url( $data['url'] ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $data['name'] ); ?></a>
						<?php else : ?>
							<?php echo esc_html( $data['name'] ); ?>
						<?php endif; ?>
					</h3>
				<?php endif; ?>
				<?php if ( $rating ) : ?>
					<div class="bizr-summary__score">
						<span class="bizr-summary__rating" aria-hidden="true"><?php echo esc_html( number_format_i18n( $rating, 1 ) ); ?></span>
						<?php self::stars( $rating ); ?>
						<?php if ( $count ) : ?>
							<span class="bizr-summary__count">
								<?php
								/* translators: %s: number of reviews. */
								echo esc_html( sprintf( _n( 'Based on %s review', 'Based on %s reviews', $count, 'bizreview' ), number_format_i18n( $count ) ) );
								?>
							</span>
						<?php endif; ?>
					</div>
				<?php endif; ?>
				<?php if ( ! empty( $data['formatted_address'] ) ) : ?>
					<p class="bizr-summary__meta"><?php echo esc_html( $data['formatted_address'] ); ?></p>
				<?php endif; ?>
			</div>
			<?php if ( 'show' === $atts['write_review'] && ! empty( $data['write_review_url'] ) ) : ?>
				<a class="bizr-btn" href="<?php echo esc_url( $data['write_review_url'] ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Write a review', 'bizreview' ); ?><span class="bizr-sr"><?php esc_html_e( '(opens Google in a new tab)', 'bizreview' ); ?></span></a>
			<?php endif; ?>
		</header>
		<?php
	}

	/**
	 * Compact rating badge.
	 *
	 * @param array $data Places result.
	 * @param array $atts Attributes.
	 * @return void
	 */
	private static function badge( $data, $atts ) {
		$rating = isset( $data['rating'] ) ? (float) $data['rating'] : 0;
		$count  = isset( $data['user_ratings_total'] ) ? (int) $data['user_ratings_total'] : 0;
		$url    = ! empty( $data['url'] ) ? $data['url'] : '';
		$tag    = $url ? 'a' : 'div';
		?>
		<<?php echo esc_attr( $tag ); ?> class="bizr-badge"<?php echo $url ? ' href="' . esc_url( $url ) . '" target="_blank" rel="noopener"' : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inline. ?>>
			<span class="bizr-badge__logo"><?php echo self::google_logo( 28 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG markup. ?></span>
			<span class="bizr-badge__body">
				<span class="bizr-badge__title"><?php echo esc_html( ( 'show' === $atts['place_info'] && ! empty( $data['name'] ) ) ? $data['name'] : __( 'Google Rating', 'bizreview' ) ); ?></span>
				<span class="bizr-badge__score">
					<strong aria-hidden="true"><?php echo esc_html( number_format_i18n( $rating, 1 ) ); ?></strong>
					<?php self::stars( $rating ); ?>
				</span>
				<?php if ( $count ) : ?>
					<span class="bizr-badge__count">
						<?php
						/* translators: %s: number of reviews. */
						echo esc_html( sprintf( _n( '%s review', '%s reviews', $count, 'bizreview' ), number_format_i18n( $count ) ) );
						?>
					</span>
				<?php endif; ?>
			</span>
		</<?php echo esc_attr( $tag ); ?>>
		<?php
	}

	/**
	 * Accessible horizontal carousel built on CSS scroll snapping.
	 *
	 * @param array $reviews Reviews.
	 * @param array $atts    Attributes.
	 * @return void
	 */
	private static function slider( $reviews, $atts ) {
		?>
		<div class="bizr-carousel" role="region" aria-roledescription="<?php esc_attr_e( 'carousel', 'bizreview' ); ?>" aria-label="<?php esc_attr_e( 'Reviews', 'bizreview' ); ?>" data-autoplay="<?php echo esc_attr( 'yes' === $atts['autoplay'] ? '1' : '0' ); ?>">
			<div class="bizr__items bizr-carousel__track" tabindex="0">
				<?php
				$total = count( $reviews );
				foreach ( $reviews as $i => $review ) {
					/* translators: 1: slide number, 2: number of slides. */
					self::card( $review, $atts, 'group', sprintf( __( '%1$d of %2$d', 'bizreview' ), $i + 1, $total ) );
				}
				?>
			</div>
			<div class="bizr-carousel__nav" hidden>
				<button type="button" class="bizr-carousel__btn" data-dir="-1" aria-label="<?php esc_attr_e( 'Previous reviews', 'bizreview' ); ?>"><svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false"><path d="M15 18l-6-6 6-6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg></button>
				<button type="button" class="bizr-carousel__btn" data-dir="1" aria-label="<?php esc_attr_e( 'Next reviews', 'bizreview' ); ?>"><svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false"><path d="M9 18l6-6-6-6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg></button>
			</div>
		</div>
		<?php
	}

	/**
	 * One review card.
	 *
	 * @param array  $review Review.
	 * @param array  $atts   Attributes.
	 * @param string $role   ARIA role (listitem or group).
	 * @param string $label  Optional aria-label (slides).
	 * @return void
	 */
	private static function card( $review, $atts, $role, $label = '' ) {
		$author = isset( $review['author_name'] ) ? $review['author_name'] : '';
		$text   = isset( $review['text'] ) ? trim( (string) $review['text'] ) : '';
		$rating = isset( $review['rating'] ) ? (float) $review['rating'] : 0;
		$date   = isset( $review['relative_time_description'] ) ? $review['relative_time_description'] : '';
		$time   = ! empty( $review['time'] ) ? (int) $review['time'] : 0;
		$id     = 'bizr-' . wp_unique_id();
		?>
		<article class="bizr-card" role="<?php echo esc_attr( $role ); ?>"<?php echo $label ? ' aria-roledescription="' . esc_attr__( 'slide', 'bizreview' ) . '" aria-label="' . esc_attr( $label ) . '"' : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inline. ?>>
			<header class="bizr-card__head">
				<?php if ( ! empty( $review['profile_photo_url'] ) ) : ?>
					<img class="bizr-card__avatar" src="<?php echo esc_url( $review['profile_photo_url'] ); ?>" alt="" width="44" height="44" loading="lazy" decoding="async" referrerpolicy="no-referrer" data-initial="<?php echo esc_attr( function_exists( 'mb_substr' ) ? mb_substr( $author, 0, 1 ) : substr( $author, 0, 1 ) ); ?>" />
				<?php else : ?>
					<span class="bizr-card__avatar bizr-card__avatar--initial" aria-hidden="true"><?php echo esc_html( function_exists( 'mb_substr' ) ? mb_substr( $author, 0, 1 ) : substr( $author, 0, 1 ) ); ?></span>
				<?php endif; ?>
				<div class="bizr-card__who">
					<p class="bizr-card__author">
						<?php if ( ! empty( $review['author_url'] ) ) : ?>
							<a href="<?php echo esc_url( $review['author_url'] ); ?>" target="_blank" rel="noopener nofollow"><?php echo esc_html( $author ); ?></a>
						<?php else : ?>
							<?php echo esc_html( $author ); ?>
						<?php endif; ?>
					</p>
					<?php if ( 'show' === $atts['show_date'] && $date ) : ?>
						<p class="bizr-card__date">
							<?php if ( $time ) : ?>
								<time datetime="<?php echo esc_attr( gmdate( 'c', $time ) ); ?>"><?php echo esc_html( $date ); ?></time>
							<?php else : ?>
								<?php echo esc_html( $date ); ?>
							<?php endif; ?>
						</p>
					<?php endif; ?>
				</div>
				<span class="bizr-card__source" title="<?php esc_attr_e( 'Posted on Google', 'bizreview' ); ?>"><?php echo self::google_logo( 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG markup. ?></span>
			</header>
			<?php self::stars( $rating ); ?>
			<?php if ( '' !== $text ) : ?>
				<div class="bizr-card__text" id="<?php echo esc_attr( $id ); ?>">
					<?php echo wp_kses_post( wpautop( esc_html( $text ) ) ); ?>
				</div>
				<?php if ( (int) $atts['lines'] > 0 ) : ?>
					<button type="button" class="bizr-card__more" aria-expanded="false" aria-controls="<?php echo esc_attr( $id ); ?>" hidden data-less="<?php esc_attr_e( 'Show less', 'bizreview' ); ?>"><?php esc_html_e( 'Read more', 'bizreview' ); ?></button>
				<?php endif; ?>
			<?php endif; ?>
		</article>
		<?php
	}

	/**
	 * Star rating with a partial fill, exposed to screen readers as text.
	 *
	 * @param float $rating Rating 0–5.
	 * @return void
	 */
	public static function stars( $rating ) {
		$rating = max( 0, min( 5, (float) $rating ) );
		printf(
			'<span class="bizr-stars" role="img" aria-label="%1$s"><span class="bizr-stars__fill" style="width:%2$s%%"></span></span>',
			/* translators: %s: star rating, e.g. 4.5. */
			esc_attr( sprintf( __( 'Rated %s out of 5', 'bizreview' ), number_format_i18n( $rating, 1 ) ) ),
			esc_attr( round( $rating / 5 * 100, 2 ) )
		);
	}

	/**
	 * Google "G" mark.
	 *
	 * @param int $size Pixel size.
	 * @return string SVG markup.
	 */
	public static function google_logo( $size = 16 ) {
		$size = absint( $size );
		return '<svg class="bizr-g" width="' . $size . '" height="' . $size . '" viewBox="0 0 48 48" aria-hidden="true" focusable="false"><path fill="#FFC107" d="M43.6 20.5H42V20H24v8h11.3C33.7 32.7 29.2 36 24 36c-6.6 0-12-5.4-12-12s5.4-12 12-12c3.1 0 5.8 1.2 7.9 3.1l5.7-5.7C34 6.1 29.3 4 24 4 12.9 4 4 12.9 4 24s8.9 20 20 20 20-8.9 20-20c0-1.3-.1-2.4-.4-3.5z"/><path fill="#FF3D00" d="M6.3 14.7l6.6 4.8C14.7 15.1 19 12 24 12c3.1 0 5.8 1.2 7.9 3.1l5.7-5.7C34 6.1 29.3 4 24 4 16.3 4 9.7 8.3 6.3 14.7z"/><path fill="#4CAF50" d="M24 44c5.2 0 9.9-2 13.4-5.2l-6.2-5.2C29.2 35.1 26.7 36 24 36c-5.2 0-9.6-3.3-11.3-8l-6.5 5C9.5 39.6 16.2 44 24 44z"/><path fill="#1976D2" d="M43.6 20.5H42V20H24v8h11.3c-.8 2.2-2.2 4.2-4.1 5.6l6.2 5.2C37 39.2 44 34 44 24c0-1.3-.1-2.4-.4-3.5z"/></svg>';
	}
}
