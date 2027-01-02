<?php
namespace Bizreviewelementor\Widgets;

use Elementor\Widget_Base;
use Elementor\Controls_Manager;

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Elementor widget: Google reviews.
 *
 * Control IDs from 1.x (place_id, style, place_info, max_rows, min_rating,
 * padding_top, padding_bottom, bg_color) are unchanged so saved pages keep
 * their settings. Rendering is shared with the shortcode and the block.
 *
 * @since 1.0
 */
class Bizreview_Google extends Widget_Base {

	public function get_name() {
		return 'bizreview-google';
	}

	public function get_title() {
		return esc_html__( 'Google reviews', 'bizreview' );
	}

	public function get_icon() {
		return 'eicon-google-maps';
	}

	public function get_categories() {
		return array( 'bizreview-elements' );
	}

	public function get_keywords() {
		return array( 'google', 'review', 'rating', 'testimonial', 'bizreview' );
	}

	/**
	 * Styles for the chosen layout (all of them in the editor).
	 *
	 * @return string[]
	 */
	public function get_style_depends() {
		bizreview_register_frontend_assets();
		if ( $this->is_editor() ) {
			return array( 'bizreview-modern', 'bizreview-main', 'bizreview-carousel' );
		}
		$style = (string) $this->get_settings( 'style' );
		if ( bizreview_is_modern_style( $style ) ) {
			return 'slider' === $style ? array( 'bizreview-modern', 'bizreview-carousel' ) : array( 'bizreview-modern' );
		}
		$number = absint( $style );
		return ( $number >= 9 && $number <= 14 ) ? array( 'bizreview-main', 'bizreview-carousel' ) : array( 'bizreview-main' );
	}

	/**
	 * Scripts for the chosen layout (all of them in the editor).
	 *
	 * @return string[]
	 */
	public function get_script_depends() {
		bizreview_register_frontend_assets();
		if ( $this->is_editor() ) {
			return array( 'bizreview-modern', 'bizreview-carousel', 'isotope-pkgd', 'bizreview-classic' );
		}
		$style = (string) $this->get_settings( 'style' );
		if ( bizreview_is_modern_style( $style ) ) {
			if ( 'slider' === $style ) {
				return array( 'bizreview-modern', 'bizreview-carousel' );
			}
			return 'badge' === $style ? array() : array( 'bizreview-modern' );
		}
		$number = absint( $style );
		if ( 8 === $number ) {
			return array( 'isotope-pkgd', 'bizreview-classic' );
		}
		return ( $number >= 9 && $number <= 14 ) ? array( 'bizreview-carousel', 'bizreview-classic' ) : array( 'bizreview-classic' );
	}

	/**
	 * Whether Elementor's editor or preview is running.
	 *
	 * @return bool
	 */
	private function is_editor() {
		$plugin = \Elementor\Plugin::$instance;
		return ( isset( $plugin->editor ) && $plugin->editor->is_edit_mode() )
			|| ( isset( $plugin->preview ) && $plugin->preview->is_preview_mode() );
	}

	protected function register_controls() {

		$modern       = array( 'grid', 'slider', 'list', 'masonry', 'badge' );
		$modern_cards = array( 'grid', 'slider', 'list', 'masonry' );
		$numbers      = array();
		for ( $i = 1; $i <= 5; $i++ ) {
			$numbers[ (string) $i ] = (string) $i;
		}

		// ------------------------------ Content ------------------------------
		$this->start_controls_section(
			'bizreview_google_set',
			array(
				'label' => esc_html__( 'Google review settings', 'bizreview' ),
			)
		);

		$this->add_control(
			'place_id',
			array(
				'label'       => esc_html__( 'Place ID', 'bizreview' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
				'description' => esc_html__( 'Leave empty to use the global Place ID from BizReview settings.', 'bizreview' ) . ' <a href="https://developers.google.com/maps/documentation/places/web-service/place-id" target="_blank" rel="noopener">' . esc_html__( 'Find a Place ID', 'bizreview' ) . '</a>',
			)
		);

		$this->add_control(
			'style',
			array(
				'label'       => esc_html__( 'Layout', 'bizreview' ),
				'type'        => Controls_Manager::SELECT,
				'label_block' => true,
				'default'     => '1',
				'options'     => bizreview_styles(),
			)
		);

		$this->add_control(
			'place_info',
			array(
				'label'        => esc_html__( 'Place Info', 'bizreview' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => esc_html__( 'Show', 'bizreview' ),
				'label_off'    => esc_html__( 'Hide', 'bizreview' ),
				'return_value' => 'show',
				'default'      => 'show',
			)
		);

		$this->add_control(
			'max_rows',
			array(
				'label'   => esc_html__( 'Max Rows', 'bizreview' ),
				'type'    => Controls_Manager::SELECT,
				'default' => '5',
				'options' => $numbers,
			)
		);

		$this->add_control(
			'min_rating',
			array(
				'label'   => esc_html__( 'Min Rating', 'bizreview' ),
				'type'    => Controls_Manager::SELECT,
				'default' => '1',
				'options' => $numbers,
			)
		);

		$this->add_control(
			'sort',
			array(
				'label'   => esc_html__( 'Order', 'bizreview' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'default',
				'options' => array(
					'default' => esc_html__( 'Most relevant (Google)', 'bizreview' ),
					'newest'  => esc_html__( 'Newest first', 'bizreview' ),
					'highest' => esc_html__( 'Highest rating first', 'bizreview' ),
					'lowest'  => esc_html__( 'Lowest rating first', 'bizreview' ),
				),
			)
		);

		$this->add_control(
			'hide_empty',
			array(
				'label'        => esc_html__( 'Hide reviews without text', 'bizreview' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => '',
			)
		);

		$this->add_control(
			'columns',
			array(
				'label'     => esc_html__( 'Columns', 'bizreview' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => '3',
				'options'   => array(
					'1' => '1',
					'2' => '2',
					'3' => '3',
					'4' => '4',
				),
				'condition' => array( 'style' => array( 'grid', 'slider', 'masonry' ) ),
			)
		);

		$this->add_control(
			'lines',
			array(
				'label'       => esc_html__( 'Lines before “Read more”', 'bizreview' ),
				'description' => esc_html__( '0 shows the full text.', 'bizreview' ),
				'type'        => Controls_Manager::NUMBER,
				'min'         => 0,
				'max'         => 20,
				'default'     => 5,
				'condition'   => array( 'style' => $modern_cards ),
			)
		);

		$this->add_control(
			'write_review',
			array(
				'label'        => esc_html__( '“Write a review” button', 'bizreview' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'show',
				'default'      => 'show',
				'condition'    => array( 'style' => $modern_cards ),
			)
		);

		$this->add_control(
			'show_date',
			array(
				'label'        => esc_html__( 'Review date', 'bizreview' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'show',
				'default'      => 'show',
				'condition'    => array( 'style' => $modern_cards ),
			)
		);

		$this->add_control(
			'autoplay',
			array(
				'label'        => esc_html__( 'Autoplay', 'bizreview' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => '',
				'condition'    => array( 'style' => 'slider' ),
			)
		);

		$this->end_controls_section();

		// ------------------------------ Style ------------------------------
		$this->start_controls_section(
			'bizreview_google_section',
			array(
				'label' => esc_html__( 'Section', 'bizreview' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'padding_top',
			array(
				'label'   => esc_html__( 'Section Padding Top', 'bizreview' ),
				'type'    => Controls_Manager::NUMBER,
				'default' => '50',
			)
		);

		$this->add_control(
			'padding_bottom',
			array(
				'label'   => esc_html__( 'Section Padding Bottom', 'bizreview' ),
				'type'    => Controls_Manager::NUMBER,
				'default' => '50',
			)
		);

		$this->add_control(
			'bg_color',
			array(
				'label'   => esc_html__( 'Section Background Color', 'bizreview' ),
				'type'    => Controls_Manager::COLOR,
				'default' => '#fff',
			)
		);

		$this->add_control(
			'accent_color',
			array(
				'label'     => esc_html__( 'Accent Color', 'bizreview' ),
				'type'      => Controls_Manager::COLOR,
				'condition' => array( 'style' => $modern ),
			)
		);

		$this->add_control(
			'card_color',
			array(
				'label'     => esc_html__( 'Card Background', 'bizreview' ),
				'type'      => Controls_Manager::COLOR,
				'condition' => array( 'style' => $modern ),
			)
		);

		$this->add_control(
			'text_color',
			array(
				'label'     => esc_html__( 'Text Color', 'bizreview' ),
				'type'      => Controls_Manager::COLOR,
				'condition' => array( 'style' => $modern ),
			)
		);

		$this->add_control(
			'radius',
			array(
				'label'     => esc_html__( 'Corner Radius (px)', 'bizreview' ),
				'type'      => Controls_Manager::NUMBER,
				'min'       => 0,
				'max'       => 40,
				'condition' => array( 'style' => $modern ),
			)
		);

		$this->end_controls_section();
	}

	protected function render() {
		$settings = $this->get_settings_for_display();
		$atts     = array_intersect_key( (array) $settings, bizreview_shortcode_defaults() );

		// Elementor stores an unset NUMBER control as an empty string.
		if ( isset( $atts['lines'] ) && '' === $atts['lines'] ) {
			$atts['lines'] = '5';
		}

		echo bizreview_render_google_reviews( $atts ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from escaped template output.
	}
}
