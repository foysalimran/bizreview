<?php
/**
 * Prints a feed.
 *
 * @package BizReview
 */

namespace ThemeAtelier\BizReview\Feeds;

use ThemeAtelier\BizReview\Core\SourceStore;
use ThemeAtelier\BizReview\Edition\Edition;
use ThemeAtelier\BizReview\Frontend\Carousel;
use ThemeAtelier\BizReview\Frontend\Columns;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Feed renderer.
 */
class FeedRenderer {

	/**
	 * Of pictures: the ones of the sample posts are part of the page.
	 */
	const PROTOCOLS = array( 'http', 'https', 'data' );

	const HANDLE = 'bizreview-feed';

	/**
	 * A saved feed.
	 *
	 * @param int $id Feed ID.
	 * @return string
	 */
	public static function feed( $id ) {
		$settings = FeedStore::settings( (int) $id );
		if ( null === $settings ) {
			return bizreview_admin_error_notice( __( 'This social feed does not exist any more.', 'bizreview' ) );
		}
		$data = self::fetch( $settings );
		return is_wp_error( $data ) ? bizreview_admin_error_notice( $data->get_error_message() ) : self::render( $settings, $data );
	}

	/**
	 * Styles and scripts.
	 *
	 * @param array|null $s Settings; only registers without.
	 * @return void
	 */
	public static function assets( $s = null ) {
		if ( ! wp_style_is( self::HANDLE, 'registered' ) ) {
			wp_register_style( self::HANDLE, BIZREVIEW_DIR_URL . 'assets/css/feed.css', array(), BIZREVIEW_VERSION );
			wp_register_script( self::HANDLE, BIZREVIEW_DIR_URL . 'assets/js/feed.js', array(), BIZREVIEW_VERSION, true );
		}
		if ( $s ) {
			wp_enqueue_style( self::HANDLE );
			wp_enqueue_script( self::HANDLE );
			if ( 'slider' === $s['layout'] ) {
				Carousel::assets();
			}
			Edition::feed_assets( $s );
		}
	}

	/**
	 * Profile and the posts to show.
	 *
	 * @param array $s Settings.
	 * @return array|\WP_Error { profile, posts, networks }
	 */
	public static function fetch( array $s ) {
		$accounts = array();
		foreach ( SourceStore::feeds() as $source ) {
			$accounts[ $source['id'] ] = $source;
		}
		$list = array();
		foreach ( array_merge( array( $s['source'] ), Edition::feed_more( $s ) ) as $id ) {
			if ( isset( $accounts[ $id ] ) ) {
				$data = Networks::get( $accounts[ $id ]['provider'] )->data( $accounts[ $id ] );
				// With several accounts one that does not answer is left out.
				if ( ! is_wp_error( $data ) ) {
					// Posts with a hashtag are by others, whose names are not known.
					$author = empty( $data['profile']['tag'] ) ? array_intersect_key( $data['profile'], array_flip( array( 'name', 'handle', 'url', 'avatar' ) ) ) : array();
					foreach ( $data['posts'] as $i => $post ) {
						$data['posts'][ $i ] += array( 'author' => $author );
					}
					$list[] = $data;
				}
			}
		}
		if ( ! $list ) {
			return isset( $data ) ? $data : new \WP_Error( 'bizreview_feed', __( 'The account of this feed is not connected any more.', 'bizreview' ) );
		}
		$posts = array_merge( ...array_column( $list, 'posts' ) );
		if ( count( $list ) > 1 ) {
			usort(
				$posts,
				static function ( $a, $b ) {
					return $b['time'] <=> $a['time'];
				}
			);
		}
		if ( 'all' !== $s['show'] ) {
			$videos = 'videos' === $s['show'];
			$posts  = array_filter(
				$posts,
				static function ( $post ) use ( $videos ) {
					return $videos ? 'video' === $post['type'] : in_array( $post['type'], array( 'image', 'album' ), true );
				}
			);
		}
		return array(
			'profile' => $list[0]['profile'],
			'several' => count( $list ) > 1,
			'posts'   => array_slice( array_values( Edition::feed_posts( $posts, $s ) ), 0, (int) $s['limit'] ),
		);
	}

	/**
	 * Print.
	 *
	 * @param array $settings Settings.
	 * @param array $data     Answer of fetch().
	 * @return string
	 */
	public static function render( array $settings, array $data ) {
		$s = FeedSettings::sanitize( $settings );
		self::assets( $s );
		$posts = $data['posts'];
		$name  = '' !== $s['heading'] ? $s['heading'] : ( $data['several'] ? '' : $data['profile']['name'] );
		$first = reset( $posts );
		$ratio = 'auto' === $s['ratio'] || 'masonry' === $s['layout'] ? ( $first ? Networks::of( $first['network'] )->ratio() : 'square' ) : $s['ratio'];
		$css   = array(
			'--bf-gap'      => $s['gap'] . 'px',
			'--bf-radius'   => $s['radius'] . 'px',
			'--bf-lines'    => $s['lines'],
			'--bf-accent'   => $s['accent_color'],
			'--bf-card'     => $s['card_color'],
			'--bf-text'     => $s['text_color'],
			'background'    => $s['bg_color'],
			'font-size'     => $s['font_size'] . 'px',
			'padding-block' => (int) $s['padding'] ? $s['padding'] . 'px' : '',
		);
		$columns = FeedSettings::columns( $s );
		$css    += Columns::css( $columns, '--bf-n' );
		$style   = '';
		foreach ( $css as $property => $value ) {
			$style .= '' !== $value ? $property . ':' . $value . ';' : '';
		}
		$classes = array_merge( array( 'bizr-f', 'bizr-f--' . $s['layout'], 'bizr-f--' . ( 'post' === $s['card'] ? 'card bizr-f--post' : $s['card'] ), 'bizr-f--' . $s['scheme'], 'bizr-f--' . $s['card_style'], 'bizr-f--r-' . $ratio, 'bizr-f--c' . $columns[0] ), Edition::feed_classes( $s ) );
		ob_start();
		printf(
			'<section class="%1$s" style="%2$s" aria-label="%3$s" data-click="%4$s">',
			esc_attr( implode( ' ', $classes ) ),
			esc_attr( $style ),
			/* translators: %s: name of an account. */
			esc_attr( '' !== $name ? sprintf( __( 'Posts by %s', 'bizreview' ), $name ) : __( 'Social media posts', 'bizreview' ) ),
			esc_attr( $s['click'] )
		);
		self::header( $s, $data, $name );
		if ( $posts ) {
			$post = static function ( $post ) use ( $s, $data ) {
				self::post( $post, array( 'with_source' => $data['several'] ) + $s );
			};
			if ( 'slider' === $s['layout'] ) {
				Carousel::render( $s, $columns, $posts, $post, __( 'Posts', 'bizreview' ), in_array( $s['card'], array( 'overlay', 'photo' ), true ) );
			} else {
				echo '<div class="bizr-f__items" role="list"' . Edition::feed_items_attrs( $s, $posts ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Numbers only.
				array_map( $post, $posts );
				echo '</div>';
			}
			Edition::feed_after( $s, $posts );
		}
		echo '</section>';
		return ob_get_clean();
	}

	/**
	 * Profile above the posts.
	 *
	 * @param array  $s    Settings.
	 * @param array  $data Data.
	 * @param string $name Title.
	 * @return void
	 */
	private static function header( array $s, array $data, $name ) {
		$p = $data['profile'];
		if ( ! $s['show_header'] || $data['several'] ) {
			if ( '' !== $s['heading'] ) {
				echo '<h3 class="bizr-f__title">' . esc_html( $s['heading'] ) . '</h3>';
			}
			return;
		}
		$first   = reset( $data['posts'] );
		$network = $first ? $first['network'] : '';
		if ( $s['show_cover'] && ! empty( $p['cover'] ) ) {
			echo '<img class="bizr-f__cover" src="' . esc_url( Images::url( $network, $p['url'] . '#cover', $p['cover'] ) ) . '" alt="" loading="lazy" decoding="async" referrerpolicy="no-referrer" />';
		}
		echo '<header class="bizr-f__head">';
		if ( '' !== $p['avatar'] ) {
			echo '<img class="bizr-f__avatar" src="' . esc_url( Images::url( $network, $p['url'], $p['avatar'] ) ) . '" alt="" width="56" height="56" loading="lazy" referrerpolicy="no-referrer" />';
		}
		echo '<div class="bizr-f__who"><h3 class="bizr-f__name">' . ( '' !== $p['url'] ? '<a href="' . esc_url( $p['url'] ) . '" target="_blank" rel="noopener">' . esc_html( $name ) . '</a>' : esc_html( $name ) ) . '</h3>';
		$facts = array();
		if ( '' !== $p['handle'] && $p['handle'] !== $name ) {
			$facts[] = $p['handle'];
		}
		if ( $s['show_counts'] && ! empty( $p['likes'] ) ) {
			/* translators: %s: number of likes. */
			$facts[] = sprintf( _n( '%s like', '%s likes', $p['likes'], 'bizreview' ), self::short( $p['likes'] ) );
		}
		if ( $s['show_counts'] && $p['followers'] ) {
			/* translators: %s: number of followers. */
			$facts[] = sprintf( _n( '%s follower', '%s followers', $p['followers'], 'bizreview' ), self::short( $p['followers'] ) );
		}
		if ( $network ) {
			$facts[] = Networks::of( $network )->label();
		}
		echo '<p class="bizr-f__facts">' . esc_html( implode( ' · ', $facts ) ) . '</p>';
		if ( $s['show_bio'] && '' !== $p['bio'] ) {
			echo '<p class="bizr-f__bio">' . nl2br( esc_html( $p['bio'] ) ) . '</p>';
		}
		echo '</div>';
		if ( $s['follow'] && '' !== $p['url'] && empty( $p['tag'] ) ) {
			echo '<a class="bizr-f__btn" href="' . esc_url( $p['url'] ) . '" target="_blank" rel="noopener">' . esc_html( 'youtube' === $network ? __( 'Subscribe', 'bizreview' ) : __( 'Follow', 'bizreview' ) ) . '<span class="bizr-f__sr"> ' . esc_html__( '(opens in a new tab)', 'bizreview' ) . '</span></a>';
		}
		echo '</header>';
	}

	/**
	 * One post.
	 *
	 * @param array $post Post.
	 * @param array $s    Settings.
	 * @return void
	 */
	private static function post( array $post, array $s ) {
		if ( 'x' === $post['network'] ) {
			self::x_post( $post, $s );
			return;
		}
		if ( 'post' === $s['card'] ) {
			self::social_post( $post, $s );
			return;
		}
		$network = Networks::of( $post['network'] );
		$text    = '' !== $post['title'] ? $post['title'] : $post['text'];
		$date    = self::when( $post );
		$words   = wp_trim_words( $text, 14 );
		if ( '' === $words ) {
			/* translators: 1: network, 2: date. */
			$words = sprintf( __( '%1$s post of %2$s', 'bizreview' ), $network->label(), $date );
		}
		$plays = 'play' === $s['click'] && in_array( $post['network'], array( 'youtube', 'tiktok' ), true ) && '' !== $post['embed'];
		$here  = $plays || ( 'video' === $post['type'] && ! in_array( $s['click'], array( 'open', 'play' ), true ) );
		$image = '' !== $post['image'] ? Images::url( $post['network'], $post['id'], $post['image'] ) : '';

		echo '<article class="bizr-f__post is-' . esc_attr( $post['network'] ) . ( '' === $image ? ' is-text' : '' ) . '" role="listitem"' . Edition::feed_post_attrs( $post, $s ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped there.
		echo '<a class="bizr-f__media" href="' . esc_url( $post['url'] ) . '" target="_blank" rel="noopener"' . ( $plays ? ' data-play="' . esc_url( $post['embed'] ) . '"' : '' ) . ' aria-label="' . esc_attr( ( $here ? __( 'Play:', 'bizreview' ) . ' ' : '' ) . $words ) . '">';
		if ( '' !== $image ) {
			echo '<img src="' . esc_url( $image, self::PROTOCOLS ) . '" alt="" loading="lazy" decoding="async" referrerpolicy="no-referrer" />';
		}
		if ( 'video' === $post['type'] || 'album' === $post['type'] ) {
			echo '<span class="bizr-f__kind bizr-f__kind--' . esc_attr( $post['type'] ) . '" aria-hidden="true">' . self::icon( $post['type'] ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed icons.
		}
		echo '</a>';

		if ( 'photo' !== $s['card'] || '' === $image ) {
			echo '<div class="bizr-f__body">';
			if ( $s['show_text'] && '' !== $text ) {
				echo '<p class="bizr-f__text' . ( '' !== $post['title'] ? ' is-title' : '' ) . '">' . nl2br( esc_html( $text ) ) . '</p>';
			}
			$facts = array();
			// Without the profile above, the post says where it is from.
			if ( ! $s['show_header'] || $s['with_source'] ) {
				$facts[] = esc_html( $network->label() );
			}
			if ( $s['show_date'] && '' !== $date ) {
				$facts[] = self::time( $post, $s );
			}
			$facts = array_merge( $facts, self::stats( $post, $s ) );
			if ( ! empty( $post['place'] ) ) {
				$facts[] = esc_html( $post['place'] );
			}
			$facts = array_filter( $facts );
			if ( $facts ) {
				echo '<p class="bizr-f__meta"><span>' . implode( '</span><span>', $facts ) . '</span></p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above.
			}
			echo '</div>';
		}
		Edition::feed_post_extras( $post, $s );
		echo '</article>';
	}

	/**
	 * Likes, comments and views.
	 *
	 * @param array $post Post.
	 * @param array $s    Settings.
	 * @return string[] Escaped.
	 */
	private static function stats( array $post, array $s ) {
		if ( ! $s['show_stats'] ) {
			return array();
		}
		return array_filter(
			array(
				/* translators: %s: number of views. */
				$post['views'] ? esc_html( sprintf( _n( '%s view', '%s views', $post['views'], 'bizreview' ), self::short( $post['views'] ) ) ) : '',
				/* translators: %s: number of likes. */
				$post['likes'] ? esc_html( sprintf( _n( '%s like', '%s likes', $post['likes'], 'bizreview' ), self::short( $post['likes'] ) ) ) : '',
				/* translators: %s: number of comments. */
				$post['comments'] ? esc_html( sprintf( _n( '%s comment', '%s comments', $post['comments'], 'bizreview' ), self::short( $post['comments'] ) ) ) : '',
			)
		);
	}

	/**
	 * Date of a post as HTML. "2 days ago" is brought up to date by the script,
	 * because a cache can keep the page for long.
	 *
	 * @param array $post Post.
	 * @param array $s    Settings.
	 * @return string Escaped.
	 */
	private static function time( array $post, array $s ) {
		$date = self::when( $post );
		$ago  = 'ago' === $s['date_style'] && 'event' !== $post['type'];
		/* translators: %s: length of time, such as "2 days". */
		$text = $ago ? sprintf( __( '%s ago', 'bizreview' ), human_time_diff( $post['time'] ) ) : $date;
		return '<time datetime="' . esc_attr( gmdate( 'c', $post['time'] ) ) . '"' . ( $ago ? ' data-ago title="' . esc_attr( $date ) . '"' : '' ) . '>' . esc_html( $text ) . '</time>';
	}

	/**
	 * Text with its links and hashtags.
	 *
	 * @param string $text    Text.
	 * @param string $network Network.
	 * @return string Escaped.
	 */
	private static function linked( $text, $network ) {
		$tags = array(
			'facebook'  => 'https://www.facebook.com/hashtag/',
			'instagram' => 'https://www.instagram.com/explore/tags/',
			'youtube'   => 'https://www.youtube.com/hashtag/',
			'tiktok'    => 'https://www.tiktok.com/tag/',
		);
		return nl2br(
			preg_replace_callback(
				'~https?://[^\s<>"]+[^\s<>".,;:!?)\]]|(?<![\p{L}\p{M}\p{N}_&/])#([\p{L}\p{M}\p{N}_]*\p{L}[\p{L}\p{M}\p{N}_]*)~u',
				static function ( $found ) use ( $tags, $network ) {
					$tag = isset( $found[1] );
					if ( $tag && ! isset( $tags[ $network ] ) ) {
						return $found[0];
					}
					$url = $tag ? $tags[ $network ] . rawurlencode( $found[1] ) : html_entity_decode( $found[0], ENT_NOQUOTES, 'UTF-8' );
					return '<a href="' . esc_url( $url ) . '" target="_blank" rel="noopener nofollow">' . $found[0] . '</a>';
				},
				htmlspecialchars( $text, ENT_NOQUOTES, 'UTF-8' )
			)
		);
	}

	/**
	 * A post as on the network: author and date, text, picture, numbers.
	 *
	 * @param array $post Post.
	 * @param array $s    Settings.
	 * @return void
	 */
	private static function social_post( array $post, array $s ) {
		$a     = ! empty( $post['author']['name'] ) ? $post['author'] : null;
		$name  = Networks::of( $post['network'] )->label();
		$image = '' !== $post['image'] ? Images::url( $post['network'], $post['id'], $post['image'] ) : '';
		$plays = 'play' === $s['click'] && in_array( $post['network'], array( 'youtube', 'tiktok' ), true ) && '' !== $post['embed'];
		$out   = ' target="_blank" rel="noopener"';

		echo '<article class="bizr-f__post is-social is-' . esc_attr( $post['network'] ) . '" role="listitem"' . Edition::feed_post_attrs( $post, $s ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped there.
		echo '<div class="bizr-f__by">';
		if ( $a && '' !== $a['avatar'] ) {
			echo '<img class="bizr-f__face" src="' . esc_url( Images::url( $post['network'], $a['url'], $a['avatar'] ) ) . '" alt="" width="40" height="40" loading="lazy" referrerpolicy="no-referrer" />';
		}
		echo '<div class="bizr-f__byline">';
		if ( $a ) {
			echo '<a class="bizr-f__author" href="' . esc_url( $a['url'] ) . '"' . $out . '>' . esc_html( $a['name'] ) . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed attributes.
		}
		if ( $s['show_date'] && $post['time'] ) {
			echo '<a class="bizr-f__when" href="' . esc_url( $post['url'] ) . '"' . $out . '>' . self::time( $post, $s ) . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped there.
		}
		echo '</div>';
		/* translators: %s: name of a network. */
		echo '<a class="bizr-f__net" href="' . esc_url( $post['url'] ) . '"' . $out . ' aria-label="' . esc_attr( sprintf( __( 'Open the post on %s', 'bizreview' ), $name ) ) . '">' . self::icon( 'open' ) . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed icons.
		echo '</div>';

		if ( '' !== $post['title'] ) {
			echo '<p class="bizr-f__headline">' . esc_html( $post['title'] ) . '</p>';
		}
		if ( $s['show_text'] && '' !== $post['text'] && $post['text'] !== $post['title'] ) {
			echo '<p class="bizr-f__text">' . self::linked( $post['text'], $post['network'] ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped there.
			echo '<button type="button" class="bizr-f__all" aria-expanded="false" hidden data-less="' . esc_attr__( 'Show less', 'bizreview' ) . '">' . esc_html__( 'Read more', 'bizreview' ) . '</button>';
		}
		if ( ! empty( $post['place'] ) ) {
			echo '<p class="bizr-f__meta"><span>' . esc_html( $post['place'] ) . '</span></p>';
		}
		if ( '' !== $image ) {
			/* translators: %s: name of a network. */
			$label = $plays || ( 'video' === $post['type'] && ! in_array( $s['click'], array( 'open', 'play' ), true ) ) ? __( 'Play the video', 'bizreview' ) : sprintf( __( 'Open the post on %s', 'bizreview' ), $name );
			echo '<a class="bizr-f__media" href="' . esc_url( $post['url'] ) . '"' . $out . ( $plays ? ' data-play="' . esc_url( $post['embed'] ) . '"' : '' ) . ' aria-label="' . esc_attr( $label ) . '"><img src="' . esc_url( $image, self::PROTOCOLS ) . '" alt="" loading="lazy" decoding="async" referrerpolicy="no-referrer" />'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed attributes.
			if ( 'video' === $post['type'] || 'album' === $post['type'] ) {
				echo '<span class="bizr-f__kind" aria-hidden="true">' . self::icon( $post['type'] ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed icons.
			}
			echo '</a>';
		}
		$stats = self::stats( $post, $s );
		if ( $stats ) {
			echo '<p class="bizr-f__meta"><span>' . implode( '</span><span>', $stats ) . '</span></p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped there.
		}
		Edition::feed_post_extras( $post, $s );
		echo '</article>';
	}

	/**
	 * Date of a post, or when an event begins, in the time of its place.
	 *
	 * @param array $post Post.
	 * @return string
	 */
	public static function when( array $post ) {
		if ( ! $post['time'] ) {
			return '';
		}
		return 'event' === $post['type']
			? wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $post['time'], new \DateTimeZone( $post['zone'] ) )
			: wp_date( get_option( 'date_format' ), $post['time'] );
	}

	/**
	 * A post of X. Its rules for websites: author with picture and @name,
	 * unchanged text with its links, the date as link to the post, the logo
	 * in the upper corner, and nothing of other networks in it.
	 *
	 * @param array $post Post.
	 * @param array $s    Settings.
	 * @return void
	 */
	private static function x_post( array $post, array $s ) {
		$a    = $post['author'];
		$out  = static function ( $url, $html, $attrs = '' ) {
			return '<a href="' . esc_url( $url ) . '" target="_blank" rel="noopener"' . $attrs . '>' . $html . '</a>';
		};
		$text = preg_replace_callback(
			'~https://t\.co/\w+|(?<![\w@/])@(\w{1,20})|(?<![\p{L}\p{N}_&/])#([\p{L}\p{N}_]*\p{L}[\p{L}\p{N}_]*)~u',
			static function ( $found ) use ( $post, $out ) {
				if ( isset( $found[2] ) ) {
					return $out( 'https://x.com/hashtag/' . rawurlencode( $found[2] ), $found[0] );
				}
				if ( isset( $found[1] ) ) {
					return $out( 'https://x.com/' . $found[1], $found[0] );
				}
				return $out( $found[0], isset( $post['links'][ $found[0] ] ) ? esc_html( $post['links'][ $found[0] ] ) : $found[0] );
			},
			htmlspecialchars( $post['text'], ENT_NOQUOTES, 'UTF-8' )
		);
		// "Load more" counts it; a popup would add buttons X does not allow.
		echo '<article class="bizr-f__post is-x" role="listitem"' . Edition::feed_post_attrs( $post, array( 'click' => 'open' ) + $s ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped there.
		echo '<div class="bizr-f__xhead">';
		if ( '' !== $a['avatar'] ) {
			echo $out( $a['url'], '<img class="bizr-f__xface" src="' . esc_url( Images::url( 'x', $a['url'], $a['avatar'] ) ) . '" alt="" width="40" height="40" loading="lazy" referrerpolicy="no-referrer" />', ' tabindex="-1" aria-hidden="true"' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped.
		}
		echo $out( $a['url'], '<strong>' . esc_html( $a['name'] ) . '</strong><span>' . esc_html( $a['handle'] ) . '</span>', ' class="bizr-f__xname"' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped.
		echo $out( 'https://x.com/', '<svg width="20" height="20" viewBox="0 0 24 24" role="img" aria-label="X"><path fill="currentColor" d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/></svg>', ' class="bizr-f__xlogo"' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed.
		echo '</div>';
		if ( '' !== $post['text'] ) {
			echo '<p class="bizr-f__xtext">' . nl2br( $text ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above.
		}
		if ( '' !== $post['image'] ) {
			echo $out( $post['url'], '<img src="' . esc_url( Images::url( 'x', $post['id'], $post['image'] ) ) . '" alt="" loading="lazy" decoding="async" referrerpolicy="no-referrer" />' . ( 'image' === $post['type'] ? '' : '<span class="bizr-f__kind" aria-hidden="true">' . self::icon( $post['type'] ) . '</span>' ), ' class="bizr-f__xmedia" aria-label="' . esc_attr__( 'Open the post on X', 'bizreview' ) . '"' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped.
		}
		$date = '<time datetime="' . esc_attr( gmdate( 'c', $post['time'] ) ) . '">' . esc_html( wp_date( get_option( 'time_format' ) . ' · ' . get_option( 'date_format' ), $post['time'] ) ) . '</time>';
		echo '<p class="bizr-f__xfoot">' . $out( $post['url'], $date ) . $out( $post['url'], esc_html__( 'View on X', 'bizreview' ) ) . '</p></article>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped.
	}

	/**
	 * 1234 as "1.2K".
	 *
	 * @param int $number Number.
	 * @return string
	 */
	private static function short( $number ) {
		foreach ( array(
			1000000 => 'M',
			1000    => 'K',
		) as $size => $letter ) {
			if ( $number >= $size ) {
				$value = floor( $number / $size * 10 ) / 10;
				return number_format_i18n( $value, $value < 100 && floor( $value ) !== $value ? 1 : 0 ) . $letter;
			}
		}
		return number_format_i18n( $number );
	}

	/**
	 * Icon.
	 *
	 * @param string $name Name.
	 * @return string
	 */
	private static function icon( $name ) {
		$paths = array(
			'video' => '<path d="M8 5.5v13l11-6.5z" fill="currentColor"/>',
			'album' => '<path d="M8 3h11a2 2 0 0 1 2 2v11h-2V5H8zM5 7h9a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V9a2 2 0 0 1 2-2z" fill="currentColor"/>',
			'open'  => '<path d="M14 5h5v5M19 5l-8 8M10 6H6a1 1 0 0 0-1 1v11a1 1 0 0 0 1 1h11a1 1 0 0 0 1-1v-4" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>',
		);
		return '<svg width="20" height="20" viewBox="0 0 24 24" aria-hidden="true" focusable="false">' . $paths[ $name ] . '</svg>';
	}

	/**
	 * Posts for a preview while nothing is connected.
	 *
	 * @return array
	 */
	public static function sample() {
		$posts = array();
		foreach ( array( '#7c9885', '#c08a6b', '#6d83a8', '#b7a265', '#93707f', '#5f8d94', '#a77b5a', '#7a7fa8', '#8c9a5f' ) as $i => $color ) {
			$posts[] = array(
				'network'  => 'instagram',
				'id'       => 'sample' . $i,
				'type'     => 2 === $i % 3 ? 'video' : 'image',
				'title'    => '',
				'text'     => __( 'This is how a post of yours will look here.', 'bizreview' ),
				'image'    => 'data:image/svg+xml;base64,' . base64_encode( '<svg xmlns="http://www.w3.org/2000/svg" width="600" height="600"><rect width="600" height="600" fill="' . $color . '"/></svg>' ), // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- Picture in an address.
				'url'      => '#',
				'time'     => time() - $i * DAY_IN_SECONDS,
				'likes'    => 40 + 13 * $i,
				'comments' => 3 + $i,
				'views'    => 0,
				'embed'    => '',
				'video'    => '',
				'more'     => array(),
				'author'   => array(
					'name'   => __( 'Your account', 'bizreview' ),
					'handle' => '@you',
					'url'    => '#',
					'avatar' => '',
				),
			);
		}
		return array(
			'profile' => array(
				'name'      => __( 'Your account', 'bizreview' ),
				'handle'    => '@you',
				'url'       => '#',
				'avatar'    => '',
				'bio'       => '',
				'followers' => 1200,
				'posts'     => 9,
			),
			'several' => false,
			'posts'   => $posts,
		);
	}
}
