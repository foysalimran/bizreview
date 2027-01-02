<?php
/**
 * REST: social feeds and the accounts they show.
 *
 * @package BizReview
 */

namespace ThemeAtelier\BizReview\Admin\Rest;

use ThemeAtelier\BizReview\Admin\Frame;
use ThemeAtelier\BizReview\Admin\Schema\SchemaRegistry;
use ThemeAtelier\BizReview\Core\SourceStore;
use ThemeAtelier\BizReview\Core\WidgetStore;
use ThemeAtelier\BizReview\Feeds\FeedEmbed;
use ThemeAtelier\BizReview\Feeds\FeedRenderer;
use ThemeAtelier\BizReview\Feeds\FeedSettings;
use ThemeAtelier\BizReview\Feeds\FeedStore;
use ThemeAtelier\BizReview\Feeds\Images;
use ThemeAtelier\BizReview\Feeds\Networks;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Feed endpoints.
 */
class FeedsRest extends AbstractRestController {

	/**
	 * Routes.
	 *
	 * @return void
	 */
	public function register_routes() {
		$settings = array(
			'type'     => 'object',
			'required' => true,
		);
		$record   = array( 'settings' => $settings ) + $this->text_args( array( 'title' ) );
		$this->route( '/feeds', 'GET', 'index' );
		$this->route( '/feeds', 'POST', 'save', $record );
		$this->route( '/feeds/(?P<id>\d+)', 'GET', 'get' );
		$this->route( '/feeds/(?P<id>\d+)', 'POST', 'save', $record );
		$this->route( '/feeds/(?P<id>\d+)', 'DELETE', 'delete' );
		$this->route( '/feeds/(?P<id>\d+)/duplicate', 'POST', 'duplicate' );
		$this->route( '/feeds/(?P<id>\d+)/page', 'POST', 'page' );
		$this->route( '/feeds/editor', 'GET', 'editor' );
		$this->route( '/feeds/start', 'POST', 'start', array( 'source' => array( 'type' => 'integer', 'required' => true ) ) );
		$this->route( '/feeds/preview', 'POST', 'preview', array( 'settings' => $settings ) );
		$this->route(
			'/feeds/connect',
			'POST',
			'connect',
			array(
				'network' => array(
					'type'     => 'string',
					'required' => true,
				),
				'way'     => array(
					'type'     => 'string',
					'required' => true,
				),
				'values'  => array(
					'type'    => 'object',
					'default' => array(),
				),
			) + $this->text_args( array( 'name' ) )
		);
		$this->route( '/feeds/accounts/(?P<id>\d+)', 'DELETE', 'disconnect' );
		$this->route( '/feeds/accounts/(?P<id>\d+)/check', 'POST', 'check' );
	}

	/**
	 * Accounts.
	 *
	 * @return array[]
	 */
	private static function accounts() {
		$list = array();
		foreach ( SourceStore::feeds() as $source ) {
			$network = Networks::get( $source['provider'] );
			$kept    = $network->kept( $source );
			$profile = $kept ? $kept['profile'] : array();
			$list[]  = array(
				'id'        => (string) $source['id'],
				'platform'  => $network->home(),
				'name'      => '' !== $source['name'] ? $source['name'] : $source['account'],
				'label'     => $network->label(),
				'kind'      => $network->kind( $source ),
				'way'       => isset( $source['settings']['way'] ) ? $source['settings']['way'] : '',
				'avatar'    => ! empty( $profile['avatar'] ) ? esc_url_raw( Images::url( $network->home(), $profile['url'], $profile['avatar'] ) ) : '',
				'followers' => ! empty( $profile['followers'] ) ? number_format_i18n( $profile['followers'] ) : '',
				'error'     => (string) $source['error'],
			);
		}
		return $list;
	}

	/**
	 * Networks with their ways to connect.
	 *
	 * @return array[]
	 */
	private function networks() {
		$list = Networks::choices();
		foreach ( $list as $i => $network ) {
			foreach ( $network['ways'] as $j => $way ) {
				if ( isset( $way['fields'] ) ) {
					$way['fields'] = $this->provider_fields( $way['network'], $way['fields'] );
				}
				unset( $way['network'] );
				$list[ $i ]['ways'][ $j ] = $way;
			}
		}
		return $list;
	}

	/**
	 * List of feeds and accounts.
	 *
	 * @return array
	 */
	public function index() {
		$usage    = WidgetStore::usage( FeedEmbed::TAG, FeedEmbed::BLOCK, FeedEmbed::FIND );
		$layouts  = FeedSettings::layouts();
		$accounts = array_column( self::accounts(), null, 'id' );
		$items    = array();
		foreach ( FeedStore::titles() as $id => $title ) {
			$s       = FeedStore::settings( $id );
			$items[] = array(
				'id'      => $id,
				'title'   => $title,
				'layout'  => $layouts[ $s['layout'] ],
				'account' => isset( $accounts[ $s['source'] ] ) ? $accounts[ $s['source'] ] : null,
				'usage'   => isset( $usage[ $id ] ) ? $usage[ $id ] : array(),
			);
		}
		return array(
			'items'    => $items,
			'accounts' => array_values( $accounts ),
			'networks' => $this->networks(),
		);
	}

	/**
	 * What the editor needs.
	 *
	 * @return array
	 */
	public function editor() {
		return array(
			'fields'   => SchemaRegistry::client_fields( FeedSettings::fields() ),
			'defaults' => FeedSettings::defaults(),
			'starts'   => FeedSettings::starts(),
			'looks'    => FeedSettings::looks(),
			'design'   => FeedSettings::design_ids(),
			'networks' => $this->networks(),
			'accounts' => self::accounts(),
		);
	}

	/**
	 * Preview of unsaved settings.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return array
	 */
	public function preview( $request ) {
		$s    = FeedSettings::sanitize( $request->get_param( 'settings' ) );
		$data = '' === $s['source'] ? null : FeedRenderer::fetch( $s );
		$note = '';
		if ( null === $data ) {
			$note = __( 'Choose an account to see your own posts.', 'bizreview' );
		} elseif ( is_wp_error( $data ) ) {
			$note = $data->get_error_message();
		}
		$empty = '' === $note && ! $data['posts'];
		if ( '' !== $note ) {
			$data          = FeedRenderer::sample();
			$data['posts'] = array_slice( $data['posts'], 0, (int) $s['limit'] );
		}
		$frame = Frame::capture(
			static function () use ( $s, $data ) {
				return FeedRenderer::render( $s, $data );
			}
		);
		return array(
			'html'   => Frame::page( $frame['html'], $frame['head'], $frame['foot'] ),
			'sample' => '' !== $note,
			'note'   => $empty ? __( 'No post fits these options.', 'bizreview' ) : $note,
		);
	}

	/**
	 * One feed.
	 *
	 * @param int $id Feed ID.
	 * @return array|\WP_Error
	 */
	private function record( $id ) {
		$settings = FeedStore::settings( $id );
		if ( null === $settings ) {
			return $this->fail( __( 'This feed does not exist any more.', 'bizreview' ), 404 );
		}
		return array(
			'id'       => $id,
			'title'    => get_post( $id )->post_title,
			'settings' => $settings,
		);
	}

	/**
	 * Read.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return array|\WP_Error
	 */
	public function get( $request ) {
		return $this->record( (int) $request->get_param( 'id' ) );
	}

	/**
	 * Create or change.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return array|\WP_Error
	 */
	public function save( $request ) {
		$id = (int) $request->get_param( 'id' );
		if ( $id && null === FeedStore::settings( $id ) ) {
			return $this->record( $id );
		}
		$id = FeedStore::save( $id, (string) $request->get_param( 'title' ), (array) $request->get_param( 'settings' ) );
		return is_wp_error( $id ) ? $this->fail( $id->get_error_message() ) : $this->record( $id );
	}

	/**
	 * Create a feed for an account at once, with the design that suits its
	 * network. Its shortcode works right away.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return array|\WP_Error
	 */
	public function start( $request ) {
		$accounts = array_column( self::accounts(), null, 'id' );
		$source   = (string) $request->get_param( 'source' );
		if ( ! isset( $accounts[ $source ] ) ) {
			return $this->fail( __( 'This account is not connected any more.', 'bizreview' ), 404 );
		}
		$starts = FeedSettings::starts();
		$home   = $accounts[ $source ]['platform'];
		$id     = FeedStore::save( 0, $accounts[ $source ]['name'], array( 'source' => $source ) + ( isset( $starts[ $home ] ) ? $starts[ $home ] : array() ) );
		return is_wp_error( $id ) ? $this->fail( $id->get_error_message() ) : $this->record( $id );
	}

	/**
	 * Copy.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return array|\WP_Error
	 */
	public function duplicate( $request ) {
		$feed = $this->record( (int) $request->get_param( 'id' ) );
		if ( is_wp_error( $feed ) ) {
			return $feed;
		}
		/* translators: %s: name of a feed. */
		$id = FeedStore::save( 0, sprintf( __( '%s (copy)', 'bizreview' ), $feed['title'] ), $feed['settings'] );
		return is_wp_error( $id ) ? $this->fail( $id->get_error_message() ) : $this->record( $id );
	}

	/**
	 * Delete.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return array|\WP_Error
	 */
	public function delete( $request ) {
		$feed = $this->record( (int) $request->get_param( 'id' ) );
		if ( is_wp_error( $feed ) ) {
			return $feed;
		}
		wp_delete_post( $feed['id'], true );
		return $this->index();
	}

	/**
	 * Make a draft page that shows the feed.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return array|\WP_Error
	 */
	public function page( $request ) {
		$feed = $this->record( (int) $request->get_param( 'id' ) );
		return is_wp_error( $feed ) ? $feed : $this->draft_page( $feed['title'], FeedEmbed::BLOCK, $feed['id'] );
	}

	/**
	 * Connect an account with a form.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return array|\WP_Error
	 */
	public function connect( $request ) {
		$way = Networks::way( (string) $request->get_param( 'network' ), (string) $request->get_param( 'way' ) );
		if ( ! $way || empty( $way['fields'] ) ) {
			return $this->fail( __( 'This network can only be connected by signing in.', 'bizreview' ) );
		}
		$network = $way['network'];
		$clean   = $this->provider_values( $network, (array) $request->get_param( 'values' ), $way['fields'] );
		$found   = is_wp_error( $clean ) ? $clean : $network->connect( array( 'way' => $way['id'] ) + $clean['values'], $clean['secret'] );
		if ( is_wp_error( $found ) ) {
			return $this->fail( $found->get_error_message() );
		}
		$name = trim( (string) $request->get_param( 'name' ) );
		$row  = SourceStore::add( $network->id(), $found['account'], '' !== $name ? $name : $found['profile']['name'], $found['settings'], $found['secret'] );
		if ( ! $row ) {
			return $this->fail( __( 'The account could not be saved.', 'bizreview' ), 500 );
		}
		Networks::schedule();
		Images::soon();
		return array(
			'id'   => (string) $row,
			'name' => '' !== $name ? $name : $found['profile']['name'],
		);
	}

	/**
	 * Account of the request.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return array|\WP_Error
	 */
	private function account( $request ) {
		$found = array_column( SourceStore::feeds(), null, 'id' );
		$id    = (int) $request->get_param( 'id' );
		return isset( $found[ $id ] ) ? $found[ $id ] : $this->fail( __( 'This account is not connected any more.', 'bizreview' ), 404 );
	}

	/**
	 * Remove an account.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return array|\WP_Error
	 */
	public function disconnect( $request ) {
		$source = $this->account( $request );
		if ( is_wp_error( $source ) ) {
			return $source;
		}
		Networks::remove( $source );
		return $this->index();
	}

	/**
	 * Load the posts of an account now.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return array|\WP_Error
	 */
	public function check( $request ) {
		$source = $this->account( $request );
		if ( is_wp_error( $source ) ) {
			return $source;
		}
		$network = Networks::get( $source['provider'] );
		$data    = $network->check( $network->keep_alive( $source ) );
		if ( is_wp_error( $data ) ) {
			return $this->fail( $data->get_error_message() );
		}
		Images::soon();
		return array( 'count' => count( $data['posts'] ) );
	}
}
