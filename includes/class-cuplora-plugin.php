<?php
/**
 * Plugin bootstrap.
 *
 * @package Cuplora
 */

defined( 'ABSPATH' ) || exit;

/**
 * Wires the plugin's parts together once WooCommerce is loaded.
 */
final class Cuplora_Plugin {

	/**
	 * Single instance.
	 *
	 * @var Cuplora_Plugin|null
	 */
	private static $instance = null;

	/**
	 * Returns the single instance, creating it on first call.
	 *
	 * @return Cuplora_Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Registers hooks. Does nothing when WooCommerce is not active.
	 */
	private function __construct() {
		if ( ! class_exists( 'WooCommerce' ) ) {
			// Stay quiet on the front end: pages that use the shortcode show
			// nothing instead of raw "[cuplora_advisor]" text.
			add_shortcode( 'cuplora_advisor', '__return_empty_string' );
			( new Cuplora_Dependency_Notice() )->register_hooks();
			return;
		}

		Cuplora_DB::maybe_install();

		$catalog  = new Cuplora_Catalog();
		$advisor  = new Cuplora_Advisor( $catalog );
		$settings = new Cuplora_Settings();
		$setup    = new Cuplora_Setup();

		$settings->register_hooks();
		$setup->register_hooks();
		( new Cuplora_Admin( $settings, $setup ) )->register_hooks();
		( new Cuplora_Tracking() )->register_hooks();
		( new Cuplora_Product_Meta() )->register_hooks();
		$catalog->register_hooks();
		( new Cuplora_Rest( $advisor ) )->register_hooks();
		( new Cuplora_Frontend() )->register_hooks();
		// Harmless when Elementor is not installed: its hooks never fire.
		( new Cuplora_Elementor() )->register_hooks();

		add_filter( 'plugin_action_links_' . plugin_basename( CUPLORA_FILE ), array( $this, 'action_links' ) );
	}

	/**
	 * Adds a Settings link on the Plugins screen.
	 *
	 * @param array $links Existing links.
	 * @return array
	 */
	public function action_links( $links ) {
		$url = admin_url( 'admin.php?page=cuplora-settings' );
		array_unshift(
			$links,
			'<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'cuplora' ) . '</a>',
			'<a href="' . esc_url( admin_url( 'admin.php?page=cuplora' ) ) . '">' . esc_html__( 'Dashboard', 'cuplora' ) . '</a>'
		);
		return $links;
	}
}
