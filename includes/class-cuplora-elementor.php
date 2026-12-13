<?php
/**
 * Elementor integration. Loads only when Elementor is active.
 *
 * @package Cuplora
 */

defined( 'ABSPATH' ) || exit;

/**
 * Registers the Cuplora widget and its category in Elementor.
 */
final class Cuplora_Elementor {

	/**
	 * Hooks.
	 */
	public function register_hooks() {
		add_action( 'elementor/elements/categories_registered', array( $this, 'register_category' ) );
		add_action( 'elementor/widgets/register', array( $this, 'register_widget' ) );
	}

	/**
	 * Adds a "Cuplora" category to the Elementor panel.
	 *
	 * @param \Elementor\Elements_Manager $manager Elements manager.
	 */
	public function register_category( $manager ) {
		$manager->add_category(
			'cuplora',
			array(
				'title' => __( 'Cuplora', 'cuplora' ),
				'icon'  => 'eicon-cart',
			)
		);
	}

	/**
	 * Registers the widget.
	 *
	 * @param \Elementor\Widgets_Manager $manager Widgets manager.
	 */
	public function register_widget( $manager ) {
		require_once CUPLORA_PATH . 'includes/class-cuplora-elementor-widget.php';
		$manager->register( new Cuplora_Elementor_Widget() );
	}
}
