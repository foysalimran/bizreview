<?php
/**
 * REST: platforms and the accounts connected to them.
 *
 * @package BizReview
 */

namespace ThemeAtelier\BizReview\Admin\Rest;

use ThemeAtelier\BizReview\Core\ReviewIndex;
use ThemeAtelier\BizReview\Core\SourceStore;
use ThemeAtelier\BizReview\Core\WidgetStore;
use ThemeAtelier\BizReview\Edition\Edition;
use ThemeAtelier\BizReview\Sources\GoogleBusiness;
use ThemeAtelier\BizReview\Sources\GooglePlaces;
use ThemeAtelier\BizReview\Sources\Links;
use ThemeAtelier\BizReview\Sources\Platforms;
use ThemeAtelier\BizReview\Sources\Registry;
use ThemeAtelier\BizReview\Sources\Remote;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Source endpoints.
 */
class SourcesRest extends AbstractRestController {

	/**
	 * Routes.
	 *
	 * @return void
	 */
	public function register_routes() {
		$values = array(
			'provider' => array(
				'type'     => 'string',
				'required' => true,
			),
			'values'   => array(
				'type'    => 'object',
				'default' => array(),
			),
		);
		$this->route( '/platforms', 'GET', 'platforms' );
		$this->route( '/sources', 'GET', 'index' );
		$this->route( '/sources', 'POST', 'create', $this->text_args( array( 'place_id', 'name', 'key' ) ) );
		$this->route( '/sources/connect', 'POST', 'connect', $values + $this->text_args( array( 'name' ) ) );
		$this->route( '/sources/(?P<id>\d+)', 'POST', 'update', array( 'values' => $values['values'] ) + $this->text_args( array( 'name' ) ) );
		$this->route( '/sources/(?P<id>\d+)', 'DELETE', 'delete' );
		$this->route( '/sources/(?P<id>\d+)/check', 'POST', 'check' );
		$this->route( '/sources/rebuild', 'POST', 'rebuild' );
	}

	/**
	 * Every platform and how it can be added in this edition.
	 *
	 * @return array
	 */
	public function platforms() {
		$own   = array( 'google', 'woocommerce' );
		$items = array();
		$hosts = Links::hosts();
		foreach ( Platforms::all() as $id => $platform ) {
			$api    = Registry::get( $id );
			$file   = Registry::get( 'x_' . $id );
			$remote = $api instanceof Remote;
			if ( in_array( $id, $own, true ) ) {
				$mode = $id;
			} elseif ( ! $api ) {
				$mode = 'locked';
			} else {
				$mode = $remote ? 'api' : 'import';
			}
			$items[] = array(
				'id'     => $id,
				'name'   => $platform['name'],
				'group'  => $platform['group'],
				'mode'   => $mode,
				'hosts'  => isset( $hosts[ $id ] ) ? $hosts[ $id ] : array(),
				'signIn' => 'google' === $id ? 'google' : ( $api ? $api->sign_in() : '' ),
				'fields' => $remote ? $this->provider_fields( $api ) : array(),
				'import' => $file ? 'x_' . $id : ( 'import' === $mode ? $id : '' ),
				'form'   => $file ? $this->provider_fields( $file ) : ( 'import' === $mode ? $this->provider_fields( $api ) : array() ),
			);
		}
		$custom = Registry::get( 'custom' );
		return array(
			'groups'    => Platforms::groups(),
			'platforms' => $items,
			'custom'    => $custom ? $this->provider_fields( $custom ) : null,
			'hasKey'    => '' !== (string) bizreview_get_option( 'gookey' ),
			'shop'      => class_exists( 'WooCommerce', false ),
		);
	}

	/**
	 * List.
	 *
	 * @return array
	 */
	public function index() {
		$used = array();
		foreach ( array_keys( WidgetStore::titles() ) as $id ) {
			$settings = WidgetStore::settings( $id );
			$ids      = array( $settings['source'] );
			if ( ! empty( $settings['more_sources'] ) ) {
				$ids = array_unique( array_merge( $ids, explode( ',', $settings['more_sources'] ) ) );
			}
			foreach ( $ids as $source ) {
				$used[ $source ] = isset( $used[ $source ] ) ? $used[ $source ] + 1 : 1;
			}
		}
		$items = array();
		foreach ( SourceStore::all() as $source ) {
			$id       = (string) $source['id'];
			$provider = Registry::get( $source['provider'] );
			$stored   = $provider->rules()['store'];
			$scope    = array(
				'provider' => $source['provider'],
				'status'   => 'publish',
				'hidden'   => false,
			);
			if ( $provider->needs_account() ) {
				$scope['source_id'] = (int) $id;
			}
			$import  = $stored && $provider->needs_account();
			$items[] = array(
				'id'       => $id,
				'provider' => $source['provider'],
				'platform' => Platforms::of( $source['provider'] ),
				'kind'     => $import ? 'import' : ( $provider->needs_account() ? 'api' : 'site' ),
				'label'    => $provider->label(),
				'account'  => $import || GoogleBusiness::ID === $source['provider'] ? '' : $source['account'],
				'name'     => $source['name'],
				'max'      => $provider->rules()['max'],
				'widgets'  => isset( $used[ $id ] ) ? $used[ $id ] : 0,
				'settings' => $import ? self::with_logo( $source['settings'] ) : null,
				'fields'   => $import ? $this->provider_fields( $provider ) : array(),
				// Numbers of live platforms are not stored; "Check" asks for them.
				'stats'    => $stored ? ReviewIndex::stats( $scope ) : null,
			);
		}
		return array(
			'items'   => $items,
			'hasKey'  => '' !== (string) bizreview_get_option( 'gookey' ),
			'copying' => ! ReviewIndex::complete(),
			'shop'    => class_exists( 'WooCommerce', false ),
			'pro'     => Edition::PRO,
		);
	}

	/**
	 * Settings of an imported source, the logo with its address.
	 *
	 * @param array $settings Settings.
	 * @return object
	 */
	private static function with_logo( array $settings ) {
		if ( ! empty( $settings['logo'] ) ) {
			$settings['logo'] = array(
				'id'  => (int) $settings['logo'],
				'url' => (string) wp_get_attachment_image_url( (int) $settings['logo'], 'thumbnail' ),
			);
		}
		return (object) $settings;
	}

	/**
	 * Connect an account. Nothing is saved until the platform accepted it.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return array|\WP_Error
	 */
	public function connect( $request ) {
		$id       = (string) $request->get_param( 'provider' );
		$provider = Registry::get( $id );
		if ( ! $provider || ! $provider->fields() ) {
			return $this->fail( __( 'This platform cannot be connected here.', 'bizreview' ) );
		}
		$clean = $this->provider_values( $provider, (array) $request->get_param( 'values' ) );
		if ( is_wp_error( $clean ) ) {
			return $clean;
		}
		$found = $provider->connect( $clean['values'], $clean['secret'] );
		if ( is_wp_error( $found ) ) {
			return $this->fail( $found->get_error_message() );
		}
		$name = trim( (string) $request->get_param( 'name' ) );
		$name = '' !== $name ? $name : sanitize_text_field( $found['business']['name'] );
		$row  = SourceStore::add( $id, $found['account'], $name, $found['settings'], $clean['secret'] );
		if ( ! $row ) {
			return $this->fail( __( 'The platform could not be saved.', 'bizreview' ), 500 );
		}
		return array(
			'id'    => (string) $row,
			'place' => self::summary( $found['business'] ),
		);
	}

	/**
	 * Add a Google place. A key sent along is saved, but only after Google
	 * has accepted it together with the place.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return array|\WP_Error
	 */
	public function create( $request ) {
		$place_id = trim( (string) $request->get_param( 'place_id' ) );
		$key      = trim( (string) $request->get_param( 'key' ) );
		if ( '' === $place_id ) {
			return $this->fail( __( 'Enter the Place ID of your business.', 'bizreview' ) );
		}
		$options = bizreview_get_options();
		if ( '' === $key && '' === (string) $options['gookey'] ) {
			return $this->fail( __( 'Enter your Google API key first.', 'bizreview' ) );
		}
		$api  = new \BizReview_Google_API(
			array(
				'apikey'      => '' !== $key ? $key : $options['gookey'],
				'placeid'     => $place_id,
				'api_version' => $options['api_version'],
				'language'    => $options['language'],
			)
		);
		$data = $api->get_place_data( true );
		if ( empty( $data ) ) {
			$error = $api->get_last_error();
			return $this->fail( $error ? $error : __( 'Google returned no data for this place.', 'bizreview' ) );
		}

		// Before the settings: saving a default place there adds it without a name.
		$id = SourceStore::add( 'google', $place_id, (string) $request->get_param( 'name' ) );
		$stored = get_option( SettingsRest::OPTION, array() );
		$stored = is_array( $stored ) ? $stored : array();
		$new    = $stored;
		if ( '' !== $key ) {
			$new['gookey'] = $key;
		}
		// The first place is also the one the classic shortcodes use.
		if ( empty( $new['gplaceid'] ) ) {
			$new['gplaceid'] = $place_id;
		}
		if ( $new !== $stored ) {
			update_option( SettingsRest::OPTION, bizreview_sanitize_options( $new ) );
		}
		if ( ! $id ) {
			return $this->fail( __( 'The platform could not be saved.', 'bizreview' ), 500 );
		}
		return array(
			'id'    => (string) $id,
			'place' => self::place( $data ),
		);
	}

	/**
	 * What the app shows of a place.
	 *
	 * @param array $data Google's answer.
	 * @return array
	 */
	private static function place( array $data ) {
		return array(
			'name'    => isset( $data['name'] ) ? $data['name'] : '',
			'address' => isset( $data['formatted_address'] ) ? $data['formatted_address'] : '',
			'rating'  => isset( $data['rating'] ) ? (float) $data['rating'] : 0,
			'count'   => isset( $data['user_ratings_total'] ) ? (int) $data['user_ratings_total'] : 0,
		);
	}

	/**
	 * What the app shows of a business.
	 *
	 * @param array $business Business.
	 * @return array
	 */
	private static function summary( array $business ) {
		return array_intersect_key(
			$business,
			array(
				'name'    => 1,
				'address' => 1,
				'rating'  => 1,
				'count'   => 1,
			)
		);
	}

	/**
	 * The connected account of the request.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return array|\WP_Error
	 */
	private function find( $request ) {
		$source = SourceStore::get( (int) $request->get_param( 'id' ) );
		return $source ? $source : $this->fail( __( 'This platform is not connected any more.', 'bizreview' ), 404 );
	}

	/**
	 * Change the label, and the details of a platform reviews are imported for.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return array|\WP_Error
	 */
	public function update( $request ) {
		$source = $this->find( $request );
		if ( is_wp_error( $source ) ) {
			return $source;
		}
		$row      = array( 'name' => (string) $request->get_param( 'name' ) );
		$values   = (array) $request->get_param( 'values' );
		$provider = Registry::get( $source['provider'] );
		if ( $values && $provider->needs_account() && $provider->rules()['store'] ) {
			$clean = $this->provider_values( $provider, $values );
			$found = is_wp_error( $clean ) ? $clean : $provider->connect( $clean['values'], '' );
			if ( is_wp_error( $found ) ) {
				return $this->fail( $found->get_error_message() );
			}
			$row['settings'] = wp_json_encode( $found['settings'] );
		}
		SourceStore::change( $source['id'], $row );
		return $this->index();
	}

	/**
	 * Remove.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return array|\WP_Error
	 */
	public function delete( $request ) {
		$source = $this->find( $request );
		if ( is_wp_error( $source ) ) {
			return $source;
		}
		SourceStore::delete( $source['id'] );
		return $this->index();
	}

	/**
	 * Ask the platform about the account now.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return array|\WP_Error
	 */
	public function check( $request ) {
		$source = $this->find( $request );
		if ( is_wp_error( $source ) ) {
			return $source;
		}
		$provider = Registry::get( $source['provider'] );
		if ( $provider instanceof Remote ) {
			$data = $provider->data( $source, true );
			return is_wp_error( $data ) ? $this->fail( $data->get_error_message() ) : self::summary( $data['business'] );
		}
		if ( 'google' !== $source['provider'] ) {
			return $this->fail( __( 'This platform needs no connection.', 'bizreview' ) );
		}
		$data = GooglePlaces::place( $source['account'], true );
		return is_wp_error( $data ) ? $this->fail( $data->get_error_message() ) : self::place( $data );
	}

	/**
	 * Copy own and product reviews into the index again.
	 *
	 * @return array
	 */
	public function rebuild() {
		ReviewIndex::rebuild();
		ReviewIndex::batch();
		return $this->index();
	}
}
