<?php
/**
 * Elementor: a saved BizReview widget.
 *
 * @package BizReview
 */

namespace ThemeAtelier\BizReview\Integrations;

use ThemeAtelier\BizReview\Core\WidgetStore;
use ThemeAtelier\BizReview\Frontend\Assets;
use ThemeAtelier\BizReview\Frontend\Renderer;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Elementor widget. Loaded only when Elementor asks for its widgets.
 */
class ElementorWidget extends \Elementor\Widget_Base {

	/**
	 * Id.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'bizreview-widget';
	}

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'BizReview Widget', 'bizreview' );
	}

	/**
	 * Icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-review';
	}

	/**
	 * Panel group.
	 *
	 * @return array
	 */
	public function get_categories() {
		return array( 'bizreview-elements' );
	}

	/**
	 * Search words.
	 *
	 * @return array
	 */
	public function get_keywords() {
		return array( 'review', 'rating', 'google', 'testimonial' );
	}

	/**
	 * Styles.
	 *
	 * @return array
	 */
	public function get_style_depends() {
		Assets::register();
		return array( Assets::HANDLE );
	}

	/**
	 * Scripts.
	 *
	 * @return array
	 */
	public function get_script_depends() {
		Assets::register();
		return array( 'bizreview-modern' );
	}

	/**
	 * Controls.
	 *
	 * @return void
	 */
	protected function register_controls() {
		$this->start_controls_section( 'section_widget', array( 'label' => __( 'Review widget', 'bizreview' ) ) );
		$this->add_control(
			'widget_id',
			array(
				'label'   => __( 'Widget', 'bizreview' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'default' => '0',
				'options' => array( '0' => __( 'Select a widget', 'bizreview' ) ) + WidgetStore::titles(),
			)
		);
		$this->add_control(
			'widget_note',
			array(
				'type' => \Elementor\Controls_Manager::RAW_HTML,
				'raw'  => '<a href="' . esc_url( admin_url( 'admin.php?page=bizreview-setting-admin#/widgets' ) ) . '" target="_blank">' . esc_html__( 'Add or edit widgets', 'bizreview' ) . '</a>',
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Output.
	 *
	 * @return void
	 */
	protected function render() {
		$id = absint( $this->get_settings_for_display( 'widget_id' ) );
		if ( $id ) {
			echo Renderer::widget( $id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the renderer.
		} elseif ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
			echo '<p>' . esc_html__( 'Select a review widget.', 'bizreview' ) . '</p>';
		}
	}
}
