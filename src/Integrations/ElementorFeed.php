<?php
/**
 * Elementor widget that shows a saved social feed.
 *
 * @package BizReview
 */

namespace ThemeAtelier\BizReview\Integrations;

use ThemeAtelier\BizReview\Feeds\FeedRenderer;
use ThemeAtelier\BizReview\Feeds\FeedStore;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Elementor feed.
 */
class ElementorFeed extends \Elementor\Widget_Base {

	/**
	 * Name.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'bizreview-feed';
	}

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Social Feed (BizReview)', 'bizreview' );
	}

	/**
	 * Icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-instagram-gallery';
	}

	/**
	 * Category.
	 *
	 * @return array
	 */
	public function get_categories() {
		return array( 'bizreview-elements' );
	}

	/**
	 * Words to find it.
	 *
	 * @return array
	 */
	public function get_keywords() {
		return array( 'social', 'feed', 'instagram', 'youtube', 'tiktok', 'facebook' );
	}

	/**
	 * Styles.
	 *
	 * @return array
	 */
	public function get_style_depends() {
		FeedRenderer::assets();
		return array( FeedRenderer::HANDLE );
	}

	/**
	 * Scripts.
	 *
	 * @return array
	 */
	public function get_script_depends() {
		FeedRenderer::assets();
		return array( FeedRenderer::HANDLE );
	}

	/**
	 * Controls.
	 *
	 * @return void
	 */
	protected function register_controls() {
		$this->start_controls_section( 'section_feed', array( 'label' => __( 'Social feed', 'bizreview' ) ) );
		$this->add_control(
			'feed_id',
			array(
				'label'   => __( 'Feed', 'bizreview' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'default' => '0',
				'options' => array( '0' => __( 'Select a feed', 'bizreview' ) ) + FeedStore::titles(),
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Print.
	 *
	 * @return void
	 */
	protected function render() {
		$id = absint( $this->get_settings_for_display( 'feed_id' ) );
		if ( $id ) {
			echo FeedRenderer::feed( $id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the renderer.
		} elseif ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
			echo '<p>' . esc_html__( 'Select a social feed.', 'bizreview' ) . '</p>';
		}
	}
}
