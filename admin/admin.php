<?php
/**
 * BizReview admin: settings, connection test and shortcode builder.
 *
 * The page keeps its 1.x slug (bizreview-setting-admin), option name
 * (bizreview_options) and settings group, so links and saved settings work
 * as before.
 *
 * @package BizReview
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

class Bizreview_Settings_Page {

	const PRO_URL = BIZREVIEW_PRO_URL;

	public function __construct() {
		add_action( 'admin_menu', array( $this, 'add_plugin_page' ) );
		add_action( 'admin_init', array( $this, 'page_init' ) );
		add_action( 'wp_ajax_bizreview_test_connection', array( $this, 'ajax_test_connection' ) );
		add_action( 'wp_ajax_bizreview_clear_cache', array( $this, 'ajax_clear_cache' ) );
		add_action( 'wp_ajax_bizreview_preview', array( $this, 'ajax_preview' ) );
	}

	/**
	 * Menu: top-level "BizReview" page plus the upgrade link.
	 */
	public function add_plugin_page() {
		add_menu_page(
			esc_html__( 'BizReview', 'bizreview' ),
			esc_html__( 'BizReview', 'bizreview' ),
			'manage_options',
			'bizreview-setting-admin',
			array( $this, 'create_admin_page' ),
			'dashicons-star-filled',
			6
		);
		do_action( 'bizreview_before_upgrade_pro_menu' );
		add_submenu_page( 'bizreview-setting-admin', __( '👑 Upgrade to Pro!', 'bizreview' ), sprintf( '<span class="bizreview-get-pro-text">%s</span>', __( '👑 Upgrade to Pro!', 'bizreview' ) ), 'manage_options', self::PRO_URL );
		do_action( 'bizreview_after_upgrade_pro_menu' );
	}

	/**
	 * Register the settings.
	 */
	public function page_init() {
		register_setting( 'bizreview-plugin-settings-group', 'bizreview_options', array( 'sanitize_callback' => 'bizreview_sanitize_options' ) );
	}

	/**
	 * Stop AJAX requests from users who cannot manage options. Each handler
	 * verifies the nonce itself before calling this.
	 */
	private function require_capability() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'You are not allowed to do this.', 'bizreview' ) ), 403 );
		}
	}

	/**
	 * Test the API key and Place ID currently in the form (saved or not).
	 */
	public function ajax_test_connection() {
		check_ajax_referer( 'bizreview_admin', 'nonce' );
		$this->require_capability();
		$options = bizreview_get_options();

		$key      = isset( $_POST['key'] ) ? sanitize_text_field( wp_unslash( $_POST['key'] ) ) : $options['gookey'];
		$place_id = isset( $_POST['place_id'] ) ? sanitize_text_field( wp_unslash( $_POST['place_id'] ) ) : $options['gplaceid'];
		$version  = isset( $_POST['api_version'] ) ? sanitize_key( wp_unslash( $_POST['api_version'] ) ) : $options['api_version'];
		$language = isset( $_POST['language'] ) ? sanitize_text_field( wp_unslash( $_POST['language'] ) ) : $options['language'];

		$api  = new BizReview_Google_API(
			array(
				'apikey'      => $key,
				'placeid'     => $place_id,
				'api_version' => $version,
				'language'    => $language,
			)
		);
		$data = $api->get_place_data( true );

		if ( empty( $data ) ) {
			wp_send_json_error( array( 'message' => $api->get_last_error() ) );
		}

		$labels = array(
			'new'    => __( 'Places API (New)', 'bizreview' ),
			'legacy' => __( 'Places API (Legacy)', 'bizreview' ),
		);
		$source = $api->get_source();

		wp_send_json_success(
			array(
				'name'    => isset( $data['name'] ) ? $data['name'] : '',
				'address' => isset( $data['formatted_address'] ) ? $data['formatted_address'] : '',
				'rating'  => isset( $data['rating'] ) ? round( (float) $data['rating'], 1 ) : '',
				'total'   => isset( $data['user_ratings_total'] ) ? (int) $data['user_ratings_total'] : 0,
				'reviews' => isset( $data['reviews'] ) ? count( $data['reviews'] ) : 0,
				'api'     => isset( $labels[ $source ] ) ? $labels[ $source ] : $source,
				'legacy'  => 'legacy' === $source,
			)
		);
	}

	/**
	 * Delete cached Places responses.
	 */
	public function ajax_clear_cache() {
		check_ajax_referer( 'bizreview_admin', 'nonce' );
		$this->require_capability();
		$count = bizreview_flush_cache();
		wp_send_json_success(
			array(
				/* translators: %d: number of cached places. */
				'message' => sprintf( _n( 'Cleared %d cached place. Reviews will be fetched again on the next page view.', 'Cleared %d cached places. Reviews will be fetched again on the next page view.', $count, 'bizreview' ), $count ),
			)
		);
	}

	/**
	 * Render a shortcode for the live preview.
	 */
	public function ajax_preview() {
		check_ajax_referer( 'bizreview_admin', 'nonce' );
		$this->require_capability();
		$raw  = isset( $_POST['atts'] ) && is_array( $_POST['atts'] ) ? map_deep( wp_unslash( $_POST['atts'] ), 'sanitize_text_field' ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized with map_deep().
		$html = bizreview_render_google_reviews( $raw );
		wp_send_json_success( array( 'html' => $html ) );
	}

	/**
	 * Settings page.
	 */
	public function create_admin_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$o          = bizreview_get_options();
		$has_key    = '' !== $o['gookey'];
		$has_place  = '' !== $o['gplaceid'];
		$version    = defined( 'BIZREVIEW_VERSION' ) ? BIZREVIEW_VERSION : '';
		$place_link = 'https://developers.google.com/maps/documentation/places/web-service/place-id';
		$key_link   = 'https://developers.google.com/maps/documentation/places/web-service/get-api-key';
		?>
		<div class="wrap bizr-admin">
			<h1 class="screen-reader-text"><?php esc_html_e( 'BizReview', 'bizreview' ); ?></h1>

			<header class="bizr-admin__header">
				<div class="bizr-admin__brand">
					<span class="bizr-admin__logo dashicons dashicons-star-filled" aria-hidden="true"></span>
					<div>
						<p class="bizr-admin__title"><?php esc_html_e( 'BizReview', 'bizreview' ); ?> <span class="bizr-admin__version"><?php echo esc_html( $version ); ?></span></p>
						<p class="bizr-admin__tagline"><?php esc_html_e( 'Google reviews for your website', 'bizreview' ); ?></p>
					</div>
				</div>
				<div class="bizr-admin__links">
					<a href="https://wordpress.org/plugins/bizreview/#installation" target="_blank" rel="noopener"><?php esc_html_e( 'Setup guide', 'bizreview' ); ?></a>
					<a href="https://wordpress.org/support/plugin/bizreview/" target="_blank" rel="noopener"><?php esc_html_e( 'Support', 'bizreview' ); ?></a>
					<a class="bizr-admin__pro" href="<?php echo esc_url( self::PRO_URL ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Upgrade to Pro', 'bizreview' ); ?></a>
				</div>
			</header>

			<?php
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Core's read-only flag added after options.php saves and redirects.
			if ( isset( $_GET['settings-updated'] ) ) {
				add_settings_error( 'bizreview_messages', 'bizreview_message', __( 'Settings saved.', 'bizreview' ), 'updated' );
			}
			settings_errors( 'bizreview_messages' );
			?>

			<nav class="bizr-tabs" role="tablist" aria-label="<?php esc_attr_e( 'BizReview settings', 'bizreview' ); ?>">
				<a href="#admin_general" class="bizr-tab bizreview-tab" role="tab" id="tab-admin_general" aria-controls="admin_general"><?php esc_html_e( 'Get Started', 'bizreview' ); ?></a>
				<a href="#admin_greview" class="bizr-tab bizreview-tab" role="tab" id="tab-admin_greview" aria-controls="admin_greview"><?php esc_html_e( 'Google Settings', 'bizreview' ); ?></a>
				<a href="#admin_builder" class="bizr-tab bizreview-tab" role="tab" id="tab-admin_builder" aria-controls="admin_builder"><?php esc_html_e( 'Shortcode Builder', 'bizreview' ); ?></a>
				<a href="#admin_pro" class="bizr-tab bizreview-tab" role="tab" id="tab-admin_pro" aria-controls="admin_pro"><?php esc_html_e( 'Facebook, Yelp & Custom', 'bizreview' ); ?> <span class="bizr-pill"><?php esc_html_e( 'Pro', 'bizreview' ); ?></span></a>
			</nav>

			<!-- Get started -->
			<section id="admin_general" class="bizr-panel" role="tabpanel" aria-labelledby="tab-admin_general">
				<div class="bizr-grid">
					<div class="bizr-box">
						<h2><?php esc_html_e( 'Setup checklist', 'bizreview' ); ?></h2>
						<ol class="bizr-steps">
							<li class="<?php echo $has_key ? 'is-done' : ''; ?>">
								<strong><?php esc_html_e( 'Create a Google API key', 'bizreview' ); ?></strong>
								<span><?php esc_html_e( 'In Google Cloud, enable “Places API (New)” and create an API key.', 'bizreview' ); ?> <a href="<?php echo esc_url( $key_link ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'How to get a key', 'bizreview' ); ?></a></span>
							</li>
							<li class="<?php echo $has_place ? 'is-done' : ''; ?>">
								<strong><?php esc_html_e( 'Find your Place ID', 'bizreview' ); ?></strong>
								<span><?php esc_html_e( 'Search for your business with Google’s Place ID Finder and copy the ID.', 'bizreview' ); ?> <a href="<?php echo esc_url( $place_link ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Open Place ID Finder', 'bizreview' ); ?></a></span>
							</li>
							<li class="<?php echo ( $has_key && $has_place ) ? 'is-done' : ''; ?>">
								<strong><?php esc_html_e( 'Save and test', 'bizreview' ); ?></strong>
								<span><?php esc_html_e( 'Enter both on the Google Settings tab and click “Test connection”.', 'bizreview' ); ?> <a href="#admin_greview" class="bizreview-tab-link"><?php esc_html_e( 'Go to Google Settings', 'bizreview' ); ?></a></span>
							</li>
							<li>
								<strong><?php esc_html_e( 'Show your reviews', 'bizreview' ); ?></strong>
								<span><?php esc_html_e( 'Use the “Google Reviews (BizReview)” block, the Elementor widget, the sidebar widget or a shortcode.', 'bizreview' ); ?> <a href="#admin_builder" class="bizreview-tab-link"><?php esc_html_e( 'Build a shortcode', 'bizreview' ); ?></a></span>
							</li>
						</ol>
					</div>
					<div class="bizr-box">
						<h2><?php esc_html_e( 'Quick start', 'bizreview' ); ?></h2>
						<p><?php esc_html_e( 'Paste this shortcode into any page or post to show your reviews in a modern grid:', 'bizreview' ); ?></p>
						<div class="bizr-code">
							<code id="bizr-quick-code">[bizr_google_place style="grid"]</code>
							<button type="button" class="button bizr-copy" data-copy="#bizr-quick-code"><?php esc_html_e( 'Copy', 'bizreview' ); ?></button>
						</div>
						<h3><?php esc_html_e( 'Good to know', 'bizreview' ); ?></h3>
						<ul class="bizr-list">
							<li><?php esc_html_e( 'Google’s API returns up to 5 reviews per place, chosen by Google.', 'bizreview' ); ?></li>
							<li><?php esc_html_e( 'Reviews are cached, so Google is contacted at most once per cache period for each place.', 'bizreview' ); ?></li>
							<li><?php esc_html_e( 'Styles and scripts load only on pages that show reviews.', 'bizreview' ); ?></li>
							<li><?php esc_html_e( 'If reviews are missing, administrators see the reason on the page; visitors see nothing.', 'bizreview' ); ?></li>
						</ul>
					</div>
				</div>
			</section>

			<!-- Google settings -->
			<section id="admin_greview" class="bizr-panel" role="tabpanel" aria-labelledby="tab-admin_greview" hidden>
				<form class="admin-bizreview bizr-box" method="post" action="options.php">
					<?php settings_fields( 'bizreview-plugin-settings-group' ); ?>
					<h2><?php esc_html_e( 'Google Places connection', 'bizreview' ); ?></h2>
					<table class="form-table" role="presentation">
						<tr>
							<th scope="row"><label for="bizr-gookey"><?php esc_html_e( 'Google API key', 'bizreview' ); ?></label></th>
							<td>
								<div class="bizr-secret">
									<input type="password" id="bizr-gookey" class="regular-text code" name="bizreview_options[gookey]" value="<?php echo esc_attr( $o['gookey'] ); ?>" autocomplete="off" spellcheck="false" />
									<button type="button" class="button bizr-reveal" aria-controls="bizr-gookey" aria-pressed="false" data-hide="<?php esc_attr_e( 'Hide', 'bizreview' ); ?>"><?php esc_html_e( 'Show', 'bizreview' ); ?></button>
								</div>
								<p class="description"><?php esc_html_e( 'Restrict the key to the Places API in Google Cloud. Requests are sent from your server, so use an IP restriction (or none), not a website restriction.', 'bizreview' ); ?></p>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="bizr-gplaceid"><?php esc_html_e( 'Default Place ID', 'bizreview' ); ?></label></th>
							<td>
								<input type="text" id="bizr-gplaceid" class="regular-text code" name="bizreview_options[gplaceid]" value="<?php echo esc_attr( $o['gplaceid'] ); ?>" spellcheck="false" />
								<p class="description"><?php esc_html_e( 'Used whenever a shortcode, block or widget does not set its own Place ID.', 'bizreview' ); ?> <a href="<?php echo esc_url( $place_link ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Find your Place ID', 'bizreview' ); ?></a></p>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="bizr-api-version"><?php esc_html_e( 'Google API', 'bizreview' ); ?></label></th>
							<td>
								<select id="bizr-api-version" name="bizreview_options[api_version]">
									<option value="auto" <?php selected( $o['api_version'], 'auto' ); ?>><?php esc_html_e( 'Automatic (recommended)', 'bizreview' ); ?></option>
									<option value="new" <?php selected( $o['api_version'], 'new' ); ?>><?php esc_html_e( 'Places API (New)', 'bizreview' ); ?></option>
									<option value="legacy" <?php selected( $o['api_version'], 'legacy' ); ?>><?php esc_html_e( 'Places API (Legacy)', 'bizreview' ); ?></option>
								</select>
								<p class="description"><?php esc_html_e( 'Automatic uses the Places API (New) and falls back to the legacy API for older keys. Google no longer lets new projects enable the legacy API.', 'bizreview' ); ?></p>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="bizr-language"><?php esc_html_e( 'Review language', 'bizreview' ); ?></label></th>
							<td>
								<input type="text" id="bizr-language" class="small-text code" name="bizreview_options[language]" value="<?php echo esc_attr( $o['language'] ); ?>" placeholder="en" pattern="[A-Za-z]{2,3}(-[A-Za-z0-9]{2,8})?" />
								<p class="description"><?php esc_html_e( 'Optional language code such as en, de or pt-BR. Google may translate reviews into it. Leave empty to let Google decide.', 'bizreview' ); ?></p>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="bizr-cache"><?php esc_html_e( 'Refresh reviews every', 'bizreview' ); ?></label></th>
							<td>
								<input type="number" id="bizr-cache" class="small-text" name="bizreview_options[cache_hours]" value="<?php echo esc_attr( $o['cache_hours'] ); ?>" min="1" max="24" step="1" /> <?php esc_html_e( 'hours', 'bizreview' ); ?>
								<p class="description"><?php esc_html_e( 'Shorter periods show new reviews sooner but use more API requests.', 'bizreview' ); ?></p>
							</td>
						</tr>
					</table>

					<div class="bizr-actions">
						<?php submit_button( __( 'Save Changes', 'bizreview' ), 'primary', 'submit', false ); ?>
						<button type="button" class="button" id="bizr-test"><?php esc_html_e( 'Test connection', 'bizreview' ); ?></button>
						<button type="button" class="button-link" id="bizr-clear-cache"><?php esc_html_e( 'Clear review cache', 'bizreview' ); ?></button>
					</div>
					<div id="bizr-test-result" class="bizr-result" role="status" aria-live="polite"></div>
				</form>
			</section>

			<!-- Shortcode builder -->
			<section id="admin_builder" class="bizr-panel" role="tabpanel" aria-labelledby="tab-admin_builder" hidden>
				<div class="bizr-builder">
					<form class="bizr-box bizr-builder__form" id="bizr-builder" onsubmit="return false;">
						<h2><?php esc_html_e( 'Shortcode Builder', 'bizreview' ); ?></h2>
						<p class="description"><?php esc_html_e( 'Choose options, preview the result and copy the shortcode.', 'bizreview' ); ?></p>

						<label class="bizr-field"><span><?php esc_html_e( 'Layout', 'bizreview' ); ?></span>
							<select name="style">
								<?php foreach ( bizreview_styles() as $value => $label ) : ?>
									<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $value, 'grid' ); ?>><?php echo esc_html( $label ); ?></option>
								<?php endforeach; ?>
							</select>
						</label>
						<label class="bizr-field"><span><?php esc_html_e( 'Place ID', 'bizreview' ); ?></span>
							<input type="text" name="place_id" placeholder="<?php esc_attr_e( 'Default Place ID', 'bizreview' ); ?>" />
						</label>
						<div class="bizr-row">
							<label class="bizr-field"><span><?php esc_html_e( 'Max reviews', 'bizreview' ); ?></span>
								<input type="number" name="max_rows" value="5" min="1" max="5" data-default="5" />
							</label>
							<label class="bizr-field"><span><?php esc_html_e( 'Min rating', 'bizreview' ); ?></span>
								<input type="number" name="min_rating" value="1" min="1" max="5" data-default="1" />
							</label>
						</div>
						<label class="bizr-field"><span><?php esc_html_e( 'Order', 'bizreview' ); ?></span>
							<select name="sort" data-default="default">
								<option value="default"><?php esc_html_e( 'Most relevant (Google)', 'bizreview' ); ?></option>
								<option value="newest"><?php esc_html_e( 'Newest first', 'bizreview' ); ?></option>
								<option value="highest"><?php esc_html_e( 'Highest rating first', 'bizreview' ); ?></option>
								<option value="lowest"><?php esc_html_e( 'Lowest rating first', 'bizreview' ); ?></option>
							</select>
						</label>
						<label class="bizr-check"><input type="checkbox" name="place_info" value="show" data-off="hide" data-default="show" checked /> <?php esc_html_e( 'Show business summary', 'bizreview' ); ?></label>
						<label class="bizr-check"><input type="checkbox" name="hide_empty" value="yes" data-off="no" data-default="no" /> <?php esc_html_e( 'Hide reviews without text', 'bizreview' ); ?></label>

						<fieldset class="bizr-modern-only">
							<legend><?php esc_html_e( 'Modern layout options', 'bizreview' ); ?></legend>
							<div class="bizr-row">
								<label class="bizr-field"><span><?php esc_html_e( 'Columns', 'bizreview' ); ?></span>
									<input type="number" name="columns" value="3" min="1" max="4" data-default="3" />
								</label>
								<label class="bizr-field"><span><?php esc_html_e( 'Lines before “Read more”', 'bizreview' ); ?></span>
									<input type="number" name="lines" value="5" min="0" max="20" data-default="5" />
								</label>
							</div>
							<label class="bizr-check"><input type="checkbox" name="write_review" value="show" data-off="hide" data-default="show" checked /> <?php esc_html_e( '“Write a review” button', 'bizreview' ); ?></label>
							<label class="bizr-check"><input type="checkbox" name="show_date" value="show" data-off="hide" data-default="show" checked /> <?php esc_html_e( 'Review date', 'bizreview' ); ?></label>
							<label class="bizr-check"><input type="checkbox" name="autoplay" value="yes" data-off="no" data-default="no" /> <?php esc_html_e( 'Autoplay (slider)', 'bizreview' ); ?></label>
							<div class="bizr-row">
								<label class="bizr-field"><span><?php esc_html_e( 'Accent', 'bizreview' ); ?></span><input type="color" name="accent_color" value="#1a73e8" data-default="#1a73e8" /></label>
								<label class="bizr-field"><span><?php esc_html_e( 'Card', 'bizreview' ); ?></span><input type="color" name="card_color" value="#ffffff" data-default="#ffffff" /></label>
								<label class="bizr-field"><span><?php esc_html_e( 'Text', 'bizreview' ); ?></span><input type="color" name="text_color" value="#1f2328" data-default="#1f2328" /></label>
							</div>
							<label class="bizr-field"><span><?php esc_html_e( 'Corner radius (px)', 'bizreview' ); ?></span>
								<input type="number" name="radius" value="14" min="0" max="40" data-default="14" />
							</label>
						</fieldset>

						<fieldset>
							<legend><?php esc_html_e( 'Section', 'bizreview' ); ?></legend>
							<div class="bizr-row">
								<label class="bizr-field"><span><?php esc_html_e( 'Padding top', 'bizreview' ); ?></span><input type="number" name="padding_top" value="50" min="0" data-default="50" /></label>
								<label class="bizr-field"><span><?php esc_html_e( 'Padding bottom', 'bizreview' ); ?></span><input type="number" name="padding_bottom" value="50" min="0" data-default="50" /></label>
							</div>
							<label class="bizr-field"><span><?php esc_html_e( 'Background', 'bizreview' ); ?></span><input type="color" name="bg_color" value="#ffffff" data-default="#ffffff" /></label>
						</fieldset>
					</form>

					<div class="bizr-builder__out">
						<div class="bizr-box">
							<h2><?php esc_html_e( 'Your shortcode', 'bizreview' ); ?></h2>
							<div class="bizr-code">
								<code id="bizr-shortcode">[bizr_google_place style="grid"]</code>
								<button type="button" class="button button-primary bizr-copy" data-copy="#bizr-shortcode"><?php esc_html_e( 'Copy', 'bizreview' ); ?></button>
							</div>
						</div>
						<div class="bizr-box bizr-preview-box">
							<h2><?php esc_html_e( 'Preview', 'bizreview' ); ?></h2>
							<?php if ( ! $has_key ) : ?>
								<p class="bizr-muted"><?php esc_html_e( 'Save your Google API key to see a live preview.', 'bizreview' ); ?></p>
							<?php endif; ?>
							<div id="bizr-preview" class="bizr-preview" aria-live="polite"></div>
						</div>
					</div>
				</div>
			</section>

			<!-- Pro -->
			<section id="admin_pro" class="bizr-panel" role="tabpanel" aria-labelledby="tab-admin_pro" hidden>
				<div class="bizr-box bizr-pro">
					<h2><?php esc_html_e( 'Show your own reviews with BizReview Pro', 'bizreview' ); ?></h2>
					<div class="bizr-grid bizr-grid--3">
						<div>
							<h3><span class="dashicons dashicons-edit" aria-hidden="true"></span> <?php esc_html_e( 'Your own reviews', 'bizreview' ); ?></h3>
							<p><?php esc_html_e( 'Add as many reviews and testimonials as you like, from any source, and group them in categories.', 'bizreview' ); ?></p>
						</div>
						<div>
							<h3><span class="dashicons dashicons-awards" aria-hidden="true"></span> <?php esc_html_e( 'Rating badges', 'bizreview' ); ?></h3>
							<p><?php esc_html_e( 'Link to your review profiles with badges that show your rating and number of reviews.', 'bizreview' ); ?></p>
						</div>
						<div>
							<h3><span class="dashicons dashicons-share" aria-hidden="true"></span> <?php esc_html_e( 'Facebook and Yelp', 'bizreview' ); ?></h3>
							<p><?php esc_html_e( 'Show Facebook recommendations with your own Page access token, and Yelp excerpts with your own Yelp API plan.', 'bizreview' ); ?></p>
						</div>
					</div>
					<p><a class="button button-primary button-hero" href="<?php echo esc_url( self::PRO_URL ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Upgrade to Pro', 'bizreview' ); ?></a></p>
				</div>
			</section>
		</div>
		<?php
	}
}

if ( is_admin() ) {
	$bizreview_settings_page = new Bizreview_Settings_Page();
}
