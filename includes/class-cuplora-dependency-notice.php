<?php
/**
 * Friendly banner shown when WooCommerce is missing or inactive.
 *
 * @package Cuplora
 */

defined( 'ABSPATH' ) || exit;

/**
 * Shows a "WooCommerce required" banner with a one-click fix, on the
 * Plugins screen and the Dashboard only. The Dashboard banner can be
 * dismissed per user.
 */
final class Cuplora_Dependency_Notice {

	const DISMISS_META = 'cuplora_dismissed_wc_notice';
	const WC_FILE      = 'woocommerce/woocommerce.php';

	/**
	 * Hooks.
	 */
	public function register_hooks() {
		add_action( 'admin_init', array( $this, 'handle_dismiss' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_style' ) );
		add_action( 'admin_notices', array( $this, 'render' ) );
	}

	/**
	 * Whether the banner should show on the current screen for this user.
	 *
	 * @return bool
	 */
	private function should_show() {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return false;
		}

		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen ) {
			return false;
		}

		if ( 'plugins' === $screen->id ) {
			return true;
		}

		return 'dashboard' === $screen->id && ! get_user_meta( get_current_user_id(), self::DISMISS_META, true );
	}

	/**
	 * Saves the dismissal for the current user.
	 */
	public function handle_dismiss() {
		if ( ! isset( $_GET['cuplora_dismiss_wc'] ) ) {
			return;
		}
		check_admin_referer( 'cuplora_dismiss_wc' );
		update_user_meta( get_current_user_id(), self::DISMISS_META, 1 );
		wp_safe_redirect( remove_query_arg( array( 'cuplora_dismiss_wc', '_wpnonce' ) ) );
		exit;
	}

	/**
	 * Loads the banner style only where the banner shows.
	 */
	public function enqueue_style() {
		if ( $this->should_show() ) {
			wp_enqueue_style( 'cuplora-admin-notice', CUPLORA_URL . 'assets/css/admin-notice.css', array(), CUPLORA_VERSION );
		}
	}

	/**
	 * Install or activate link for WooCommerce, depending on what the site has.
	 *
	 * @return array{url:string, label:string}|null
	 */
	private function action_link() {
		$installed = file_exists( trailingslashit( WP_PLUGIN_DIR ) . self::WC_FILE );

		if ( $installed && current_user_can( 'activate_plugins' ) ) {
			return array(
				'url'   => wp_nonce_url( self_admin_url( 'plugins.php?action=activate&plugin=' . rawurlencode( self::WC_FILE ) ), 'activate-plugin_' . self::WC_FILE ),
				'label' => __( 'Activate WooCommerce', 'cuplora' ),
			);
		}

		if ( ! $installed && current_user_can( 'install_plugins' ) ) {
			return array(
				'url'   => wp_nonce_url( self_admin_url( 'update.php?action=install-plugin&plugin=woocommerce' ), 'install-plugin_woocommerce' ),
				'label' => __( 'Install WooCommerce', 'cuplora' ),
			);
		}

		return null;
	}

	/**
	 * Prints the banner.
	 */
	public function render() {
		if ( ! $this->should_show() ) {
			return;
		}

		$action = $this->action_link();
		$screen = get_current_screen();
		?>
		<div class="notice cuplora-dep-notice">
			<span class="cuplora-dep-icon dashicons dashicons-coffee" aria-hidden="true"></span>
			<div class="cuplora-dep-content">
				<p class="cuplora-dep-title"><?php esc_html_e( 'Cuplora is almost ready', 'cuplora' ); ?></p>
				<p><?php esc_html_e( 'The coffee & tea advisor recommends products from your WooCommerce store, so it needs WooCommerce to be installed and active. Your site keeps working as normal in the meantime.', 'cuplora' ); ?></p>
				<p class="cuplora-dep-actions">
					<?php if ( $action ) : ?>
						<a class="button button-primary" href="<?php echo esc_url( $action['url'] ); ?>"><?php echo esc_html( $action['label'] ); ?></a>
					<?php else : ?>
						<em><?php esc_html_e( 'Please ask a site administrator to install and activate WooCommerce.', 'cuplora' ); ?></em>
					<?php endif; ?>
					<?php if ( $screen && 'dashboard' === $screen->id ) : ?>
						<a class="cuplora-dep-dismiss" href="<?php echo esc_url( wp_nonce_url( add_query_arg( 'cuplora_dismiss_wc', '1' ), 'cuplora_dismiss_wc' ) ); ?>"><?php esc_html_e( 'Hide this message', 'cuplora' ); ?></a>
					<?php endif; ?>
				</p>
			</div>
		</div>
		<?php
	}
}
