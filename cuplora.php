<?php
/**
 * Plugin Name:       Cuplora – AI Coffee & Tea Advisor for WooCommerce
 * Description:       A short guided quiz that recommends coffee and tea from your own WooCommerce catalog, with an AI-written reason for each pick. AI is optional and off by default: when turned on, it uses the WordPress AI Client (Settings → Connectors). Without it, simple matching rules are used.
 * Version:           1.0.0
 * Requires at least: 7.0
 * Requires PHP:      7.4
 * Author:            Codezi
 * Author URI:        https://codezisoft.com/
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       cuplora
 *
 * @package Cuplora
 */

defined( 'ABSPATH' ) || exit;

define( 'CUPLORA_VERSION', '1.0.0' );
define( 'CUPLORA_FILE', __FILE__ );
define( 'CUPLORA_PATH', plugin_dir_path( __FILE__ ) );
define( 'CUPLORA_URL', plugin_dir_url( __FILE__ ) );

require_once CUPLORA_PATH . 'includes/class-cuplora-icons.php';
require_once CUPLORA_PATH . 'includes/class-cuplora-quiz.php';
require_once CUPLORA_PATH . 'includes/class-cuplora-ai.php';
require_once CUPLORA_PATH . 'includes/class-cuplora-settings.php';
require_once CUPLORA_PATH . 'includes/class-cuplora-product-meta.php';
require_once CUPLORA_PATH . 'includes/class-cuplora-catalog.php';
require_once CUPLORA_PATH . 'includes/class-cuplora-advisor.php';
require_once CUPLORA_PATH . 'includes/class-cuplora-rest.php';
require_once CUPLORA_PATH . 'includes/class-cuplora-frontend.php';
require_once CUPLORA_PATH . 'includes/class-cuplora-dependency-notice.php';
require_once CUPLORA_PATH . 'includes/class-cuplora-db.php';
require_once CUPLORA_PATH . 'includes/class-cuplora-tracking.php';
require_once CUPLORA_PATH . 'includes/class-cuplora-setup.php';
require_once CUPLORA_PATH . 'includes/class-cuplora-admin.php';
require_once CUPLORA_PATH . 'includes/class-cuplora-elementor.php';
require_once CUPLORA_PATH . 'includes/class-cuplora-plugin.php';

/**
 * Declare compatibility with WooCommerce High-Performance Order Storage.
 */
add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', CUPLORA_FILE, true );
		}
	}
);

add_action( 'plugins_loaded', array( 'Cuplora_Plugin', 'instance' ) );

/**
 * Activation: create the analytics table, schedule clean-up and open the
 * setup guide once.
 */
function cuplora_activate() {
	Cuplora_DB::install();
	if ( ! wp_next_scheduled( 'cuplora_cleanup' ) ) {
		wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'cuplora_cleanup' );
	}
	if ( ! get_option( 'cuplora_setup_done' ) ) {
		update_option( 'cuplora_activation_redirect', 1, false );
	}
}
register_activation_hook( __FILE__, 'cuplora_activate' );

/**
 * Deactivation: stop the scheduled clean-up.
 */
function cuplora_deactivate() {
	wp_clear_scheduled_hook( 'cuplora_cleanup' );
	delete_option( 'cuplora_activation_redirect' );
}
register_deactivation_hook( __FILE__, 'cuplora_deactivate' );
