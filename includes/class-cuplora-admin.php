<?php
/**
 * The Cuplora admin area: menu, shared header and the analytics dashboard.
 *
 * @package Cuplora
 */

defined( 'ABSPATH' ) || exit;

/**
 * Admin screens.
 */
final class Cuplora_Admin {

	/**
	 * Settings screen renderer.
	 *
	 * @var Cuplora_Settings
	 */
	private $settings;

	/**
	 * Setup wizard.
	 *
	 * @var Cuplora_Setup
	 */
	private $setup;

	/**
	 * Constructor.
	 *
	 * @param Cuplora_Settings $settings Settings.
	 * @param Cuplora_Setup    $setup    Setup wizard.
	 */
	public function __construct( Cuplora_Settings $settings, Cuplora_Setup $setup ) {
		$this->settings = $settings;
		$this->setup    = $setup;
	}

	/**
	 * Hooks.
	 */
	public function register_hooks() {
		add_action( 'admin_menu', array( $this, 'add_menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
		add_action( 'admin_init', array( $this, 'activation_redirect' ) );
	}

	/**
	 * Top-level "Cuplora" menu with three screens.
	 */
	public function add_menu() {
		add_menu_page(
			__( 'Cuplora', 'cuplora' ),
			__( 'Cuplora', 'cuplora' ),
			'manage_woocommerce',
			'cuplora',
			array( $this, 'render_dashboard' ),
			'dashicons-coffee',
			56
		);
		add_submenu_page( 'cuplora', __( 'Dashboard', 'cuplora' ), __( 'Dashboard', 'cuplora' ), 'manage_woocommerce', 'cuplora', array( $this, 'render_dashboard' ) );
		add_submenu_page( 'cuplora', __( 'Settings', 'cuplora' ), __( 'Settings', 'cuplora' ), 'manage_woocommerce', 'cuplora-settings', array( $this->settings, 'render_page' ) );
		// Once setup is finished the guide leaves the menu, but its URL keeps working
		// (linked from Settings as "Run the setup guide again").
		$parent = get_option( 'cuplora_setup_done' ) ? '' : 'cuplora';
		add_submenu_page( $parent, __( 'Setup guide', 'cuplora' ), __( 'Setup guide', 'cuplora' ), 'manage_woocommerce', 'cuplora-setup', array( $this->setup, 'render' ) );
	}

	/**
	 * Sends the admin to the setup guide once, right after a single activation.
	 */
	public function activation_redirect() {
		if ( ! get_option( 'cuplora_activation_redirect' ) ) {
			return;
		}
		delete_option( 'cuplora_activation_redirect' );

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only checks whether this was a bulk activation.
		if ( wp_doing_ajax() || is_network_admin() || isset( $_GET['activate-multi'] ) || ! current_user_can( 'manage_woocommerce' ) || get_option( 'cuplora_setup_done' ) ) {
			return;
		}

		wp_safe_redirect( admin_url( 'admin.php?page=cuplora-setup' ) );
		exit;
	}

	/**
	 * Assets for Cuplora screens only.
	 *
	 * @param string $hook Current admin page hook.
	 */
	public function enqueue( $hook ) {
		// Hooks look like "toplevel_page_cuplora" and "cuplora_page_cuplora-settings".
		if ( false === strpos( (string) $hook, 'page_cuplora' ) ) {
			return;
		}

		wp_enqueue_style( 'cuplora-admin', CUPLORA_URL . 'assets/css/admin.css', array(), CUPLORA_VERSION );

		if ( false !== strpos( (string) $hook, 'cuplora-settings' ) ) {
			wp_enqueue_script( 'cuplora-settings', CUPLORA_URL . 'assets/js/admin-settings.js', array(), CUPLORA_VERSION, true );
			wp_add_inline_script(
				'cuplora-settings',
				'window.cuploraAdmin = ' . wp_json_encode(
					array(
						'icons' => Cuplora_Icons::set(),
						'i18n'  => array(
							'default'       => __( 'Default', 'cuplora' ),
							'confirmDelete' => __( 'Delete this question? It is removed when you save.', 'cuplora' ),
							'chooseIcon'    => __( 'Choose an icon', 'cuplora' ),
							'chooseTerms'   => __( 'Choose categories or tags', 'cuplora' ),
							'addMore'       => __( 'Add more', 'cuplora' ),
							'removeTerm'    => __( 'Remove', 'cuplora' ),
						),
					)
				) . ';',
				'before'
			);
		}

		if ( 'toplevel_page_cuplora' === $hook ) {
			wp_enqueue_script( 'cuplora-dashboard', CUPLORA_URL . 'assets/js/admin-dashboard.js', array(), CUPLORA_VERSION, true );
		}
	}

	/**
	 * Shared header with logo and tabs.
	 *
	 * @param string $active Active page slug.
	 */
	public static function render_header( $active ) {
		$tabs = array(
			'cuplora'          => __( 'Dashboard', 'cuplora' ),
			'cuplora-settings' => __( 'Settings', 'cuplora' ),
		);
		if ( ! get_option( 'cuplora_setup_done' ) || 'cuplora-setup' === $active ) {
			$tabs['cuplora-setup'] = __( 'Setup guide', 'cuplora' );
		}
		$ai = Cuplora_Settings::ai_available() && ! empty( Cuplora_Settings::get()['use_ai'] );
		?>
		<div class="sw-header">
			<div class="sw-brand">
				<span class="sw-logo dashicons dashicons-coffee" aria-hidden="true"></span>
				<span class="sw-brand-name">Cuplora</span>
				<span class="sw-version">v<?php echo esc_html( CUPLORA_VERSION ); ?></span>
			</div>
			<nav class="sw-tabs" aria-label="<?php esc_attr_e( 'Cuplora sections', 'cuplora' ); ?>">
				<?php foreach ( $tabs as $slug => $label ) : ?>
					<a class="sw-tab<?php echo $slug === $active ? ' is-active' : ''; ?>" href="<?php echo esc_url( admin_url( 'admin.php?page=' . $slug ) ); ?>"<?php echo $slug === $active ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $label ); ?></a>
				<?php endforeach; ?>
			</nav>
			<span class="sw-badge <?php echo $ai ? 'is-ai' : 'is-rules'; ?>">
				<?php echo $ai ? esc_html__( 'AI mode', 'cuplora' ) : esc_html__( 'Rules mode', 'cuplora' ); ?>
			</span>
		</div>
		<?php
	}

	/**
	 * Percentage helper.
	 *
	 * @param int|float $part  Part.
	 * @param int|float $whole Whole.
	 * @return string
	 */
	private static function pct( $part, $whole ) {
		if ( ! $whole ) {
			return '0%';
		}
		return number_format_i18n( ( $part / $whole ) * 100, 0 ) . '%';
	}

	/**
	 * "Getting started" checklist. Hidden once every step is done.
	 */
	private function render_checklist() {
		$counts = Cuplora_Product_Meta::tagged_counts();
		$page   = Cuplora_Setup::advisor_page();
		$live   = get_option( 'cuplora_seen_live' ) || ( $page && 'publish' === $page->post_status );

		$items = array(
			array(
				'done'  => Cuplora_Settings::ai_available() && ! empty( Cuplora_Settings::get()['use_ai'] ),
				'title' => __( 'Connect AI', 'cuplora' ),
				'text'  => __( 'Optional, but every pick gets a personal reason. Add a key under Settings → Connectors and turn AI on.', 'cuplora' ),
				'url'   => admin_url( 'admin.php?page=cuplora-settings' ),
				'cta'   => __( 'Connect AI', 'cuplora' ),
			),
			array(
				'done'  => $counts['tagged'] > 0,
				'title' => __( 'Tag your products', 'cuplora' ),
				/* translators: 1: tagged products, 2: all products. */
				'text'  => sprintf( __( '%1$s of %2$s products have a taste profile.', 'cuplora' ), number_format_i18n( $counts['tagged'] ), number_format_i18n( $counts['total'] ) ),
				'url'   => admin_url( 'admin.php?page=cuplora-setup&step=3' ),
				'cta'   => __( 'Quick-tag', 'cuplora' ),
			),
			array(
				'done'  => (bool) $live,
				'title' => __( 'Put the advisor in your shop', 'cuplora' ),
				'text'  => __( 'Publish the advisor page, or add the block or shortcode to any page.', 'cuplora' ),
				'url'   => $page ? (string) get_edit_post_link( $page->ID ) : admin_url( 'admin.php?page=cuplora-setup&step=4' ),
				'cta'   => $page ? __( 'Publish page', 'cuplora' ) : __( 'Create page', 'cuplora' ),
			),
			array(
				'done'  => Cuplora_DB::has_event( 'quiz_complete' ),
				'title' => __( 'Help your first shopper', 'cuplora' ),
				'text'  => __( 'Try the quiz yourself on the live page to see it work.', 'cuplora' ),
				'url'   => ( $page && 'publish' === $page->post_status ) ? get_permalink( $page ) : '',
				'cta'   => __( 'Open advisor', 'cuplora' ),
			),
		);

		$done = count( array_filter( wp_list_pluck( $items, 'done' ) ) );
		if ( count( $items ) === $done ) {
			return;
		}
		?>
		<div class="sw-card sw-checklist">
			<div class="sw-checklist-head">
				<div>
					<p class="sw-callout-title"><?php esc_html_e( 'Getting started', 'cuplora' ); ?></p>
					<p class="sw-muted">
						<?php
						/* translators: 1: steps done, 2: total steps. */
						echo esc_html( sprintf( __( '%1$s of %2$s done. Finish these and Cuplora starts selling for you.', 'cuplora' ), number_format_i18n( $done ), number_format_i18n( count( $items ) ) ) );
						?>
					</p>
				</div>
				<div class="sw-checklist-progress"><div class="sw-bar"><span style="width:<?php echo esc_attr( round( $done / count( $items ) * 100 ) ); ?>%"></span></div></div>
			</div>
			<ol class="sw-checklist-items">
				<?php foreach ( $items as $index => $item ) : ?>
					<li class="<?php echo $item['done'] ? 'is-done' : ''; ?>">
						<span class="sw-check-mark" aria-hidden="true"><?php echo $item['done'] ? '&#10003;' : esc_html( number_format_i18n( $index + 1 ) ); ?></span>
						<div class="sw-check-body">
							<p class="sw-check-title"><?php echo esc_html( $item['title'] ); ?><?php echo $item['done'] ? ' <span class="screen-reader-text">' . esc_html__( '(done)', 'cuplora' ) . '</span>' : ''; ?></p>
							<p class="sw-muted sw-small"><?php echo esc_html( $item['text'] ); ?></p>
						</div>
						<?php if ( ! $item['done'] && $item['url'] ) : ?>
							<a class="sw-btn sw-btn-ghost" href="<?php echo esc_url( $item['url'] ); ?>"><?php echo esc_html( $item['cta'] ); ?></a>
						<?php endif; ?>
					</li>
				<?php endforeach; ?>
			</ol>
		</div>
		<?php
	}

	/**
	 * The analytics dashboard.
	 */
	public function render_dashboard() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only range filter.
		$days = isset( $_GET['range'] ) ? absint( $_GET['range'] ) : 30;
		$days = in_array( $days, array( 7, 30, 90 ), true ) ? $days : 30;

		$cache_key = 'cuplora_stats_' . $days;
		$stats     = get_transient( $cache_key );
		if ( ! is_array( $stats ) ) {
			$stats = Cuplora_DB::stats( $days );
			set_transient( $cache_key, $stats, 5 * MINUTE_IN_SECONDS );
		}

		$t         = $stats['totals'];
		$started   = max( $t['quiz_start']['n'], $t['quiz_complete']['n'] );
		$completed = $t['quiz_complete']['n'];
		$shown     = $t['rec_shown']['n'];
		$clicks    = $t['rec_click']['n'];
		$carts     = $t['add_to_cart']['n'];
		$revenue   = $t['purchase']['revenue'];
		$orders    = $t['purchase']['orders'];
		$has_data  = $completed > 0;

		wp_add_inline_script(
			'cuplora-dashboard',
			'window.cuploraDashboard = ' . wp_json_encode(
				array(
					'daily'    => $stats['daily'],
					'currency' => html_entity_decode( get_woocommerce_currency_symbol(), ENT_QUOTES, 'UTF-8' ),
					'i18n'     => array(
						'quizzes' => __( 'Quizzes completed', 'cuplora' ),
						'revenue' => __( 'Revenue', 'cuplora' ),
					),
				)
			) . ';',
			'before'
		);

		$q_names = array();
		foreach ( Cuplora_Quiz::all() as $question ) {
			$q_names[ $question['id'] ] = $question['options'];
		}
		?>
		<div class="wrap sw-wrap">
			<?php self::render_header( 'cuplora' ); ?>
			<h1 class="screen-reader-text"><?php esc_html_e( 'Cuplora Dashboard', 'cuplora' ); ?></h1>

			<?php $this->render_checklist(); ?>

			<div class="sw-toolbar">
				<div>
					<h2 class="sw-page-title"><?php esc_html_e( 'How Cuplora is helping your shop', 'cuplora' ); ?></h2>
					<p class="sw-muted">
						<?php
						/* translators: %d: number of days. */
						echo esc_html( sprintf( _n( 'Last %d day', 'Last %d days', $days, 'cuplora' ), $days ) );
						?>
					</p>
				</div>
				<div class="sw-range" role="group" aria-label="<?php esc_attr_e( 'Date range', 'cuplora' ); ?>">
					<?php foreach ( array( 7, 30, 90 ) as $range ) : ?>
						<a class="sw-range-item<?php echo $range === $days ? ' is-active' : ''; ?>" href="<?php echo esc_url( admin_url( 'admin.php?page=cuplora&range=' . $range ) ); ?>">
							<?php
							/* translators: %d: number of days. */
							echo esc_html( sprintf( __( '%dd', 'cuplora' ), $range ) );
							?>
						</a>
					<?php endforeach; ?>
				</div>
			</div>

			<div class="sw-kpis">
				<div class="sw-card sw-kpi sw-kpi-hero">
					<span class="sw-kpi-label"><?php esc_html_e( 'Revenue from recommendations', 'cuplora' ); ?></span>
					<span class="sw-kpi-value"><?php echo wp_kses_post( wc_price( $revenue ) ); ?></span>
					<span class="sw-kpi-sub">
						<?php
						/* translators: %s: number of orders. */
						echo esc_html( sprintf( _n( 'from %s paid order', 'from %s paid orders', $orders, 'cuplora' ), number_format_i18n( $orders ) ) );
						?>
					</span>
				</div>
				<div class="sw-card sw-kpi">
					<span class="sw-kpi-label"><?php esc_html_e( 'Shoppers helped', 'cuplora' ); ?></span>
					<span class="sw-kpi-value"><?php echo esc_html( number_format_i18n( $completed ) ); ?></span>
					<span class="sw-kpi-sub">
						<?php
						/* translators: %s: percentage. */
						echo esc_html( sprintf( __( '%s finished the quiz', 'cuplora' ), self::pct( $completed, $started ) ) );
						?>
					</span>
				</div>
				<div class="sw-card sw-kpi">
					<span class="sw-kpi-label"><?php esc_html_e( 'Click-through rate', 'cuplora' ); ?></span>
					<span class="sw-kpi-value"><?php echo esc_html( self::pct( $clicks, $shown ) ); ?></span>
					<span class="sw-kpi-sub">
						<?php
						/* translators: 1: clicks, 2: recommendations shown. */
						echo esc_html( sprintf( __( '%1$s clicks on %2$s suggestions', 'cuplora' ), number_format_i18n( $clicks ), number_format_i18n( $shown ) ) );
						?>
					</span>
				</div>
				<div class="sw-card sw-kpi">
					<span class="sw-kpi-label"><?php esc_html_e( 'Added to cart', 'cuplora' ); ?></span>
					<span class="sw-kpi-value"><?php echo esc_html( number_format_i18n( $carts ) ); ?></span>
					<span class="sw-kpi-sub">
						<?php
						/* translators: %s: percentage. */
						echo esc_html( sprintf( __( '%s of shoppers helped', 'cuplora' ), self::pct( $carts, $completed ) ) );
						?>
					</span>
				</div>
			</div>

			<?php if ( ! $has_data ) : ?>
				<div class="sw-card sw-empty">
					<span class="dashicons dashicons-chart-area" aria-hidden="true"></span>
					<p class="sw-empty-title"><?php esc_html_e( 'Your numbers will appear here', 'cuplora' ); ?></p>
					<p class="sw-muted"><?php esc_html_e( 'As soon as shoppers use the advisor, you will see how many it helped, what they clicked and the sales it brought in.', 'cuplora' ); ?></p>
					<a class="sw-btn sw-btn-primary" href="<?php echo esc_url( admin_url( 'admin.php?page=cuplora-setup&step=4' ) ); ?>"><?php esc_html_e( 'Add the advisor to a page', 'cuplora' ); ?></a>
				</div>
			<?php else : ?>

			<div class="sw-grid">
				<div class="sw-card sw-span-2">
					<div class="sw-card-head">
						<h3><?php esc_html_e( 'Activity and revenue', 'cuplora' ); ?></h3>
						<div class="sw-legend">
							<span><i class="sw-dot sw-dot-bar"></i><?php esc_html_e( 'Quizzes completed', 'cuplora' ); ?></span>
							<span><i class="sw-dot sw-dot-line"></i><?php esc_html_e( 'Revenue', 'cuplora' ); ?></span>
						</div>
					</div>
					<div id="cuplora-chart" class="sw-chart" role="img" aria-label="<?php esc_attr_e( 'Daily quizzes completed and revenue from recommendations', 'cuplora' ); ?>"></div>
				</div>

				<div class="sw-card">
					<div class="sw-card-head"><h3><?php esc_html_e( 'Shopper journey', 'cuplora' ); ?></h3></div>
					<?php
					$steps = array(
						array( __( 'Started the quiz', 'cuplora' ), $started ),
						array( __( 'Got recommendations', 'cuplora' ), $completed ),
						array( __( 'Clicked a product', 'cuplora' ), $clicks ),
						array( __( 'Added to cart', 'cuplora' ), $carts ),
						array( __( 'Bought', 'cuplora' ), $t['purchase']['n'] ),
					);
					?>
					<ul class="sw-funnel">
						<?php foreach ( $steps as $step ) : ?>
							<?php $width = $started ? max( 2, min( 100, ( $step[1] / $started ) * 100 ) ) : 2; ?>
							<li>
								<div class="sw-funnel-row"><span><?php echo esc_html( $step[0] ); ?></span><strong><?php echo esc_html( number_format_i18n( $step[1] ) ); ?></strong></div>
								<div class="sw-bar"><span style="width:<?php echo esc_attr( round( $width, 1 ) ); ?>%"></span></div>
							</li>
						<?php endforeach; ?>
					</ul>
					<p class="sw-muted sw-small">
						<?php
						$total_modes = $stats['modes']['ai'] + $stats['modes']['rules'];
						/* translators: 1: percent answered by AI, 2: percent answered by rules. */
						echo esc_html( sprintf( __( 'Answered by AI: %1$s · by matching rules: %2$s', 'cuplora' ), self::pct( $stats['modes']['ai'], $total_modes ), self::pct( $stats['modes']['rules'], $total_modes ) ) );
						?>
					</p>
				</div>
			</div>

			<div class="sw-grid">
				<div class="sw-card sw-span-2">
					<div class="sw-card-head"><h3><?php esc_html_e( 'Top recommended products', 'cuplora' ); ?></h3></div>
					<table class="sw-table">
						<thead>
							<tr>
								<th scope="col"><?php esc_html_e( 'Product', 'cuplora' ); ?></th>
								<th scope="col" class="num"><?php esc_html_e( 'Shown', 'cuplora' ); ?></th>
								<th scope="col" class="num"><?php esc_html_e( 'Clicks', 'cuplora' ); ?></th>
								<th scope="col" class="num"><?php esc_html_e( 'Sold', 'cuplora' ); ?></th>
								<th scope="col" class="num"><?php esc_html_e( 'Revenue', 'cuplora' ); ?></th>
							</tr>
						</thead>
						<tbody>
						<?php foreach ( $stats['top'] as $row ) : ?>
							<?php $product = wc_get_product( (int) $row['product_id'] ); ?>
							<tr>
								<td>
									<?php if ( $product ) : ?>
										<a href="<?php echo esc_url( (string) get_edit_post_link( $product->get_id() ) ); ?>"><?php echo esc_html( $product->get_name() ); ?></a>
									<?php else : ?>
										<?php
										/* translators: %d: product ID. */
										echo esc_html( sprintf( __( 'Deleted product #%d', 'cuplora' ), (int) $row['product_id'] ) );
										?>
									<?php endif; ?>
								</td>
								<td class="num"><?php echo esc_html( number_format_i18n( (int) $row['shown'] ) ); ?></td>
								<td class="num"><?php echo esc_html( number_format_i18n( (int) $row['clicks'] ) ); ?></td>
								<td class="num"><?php echo esc_html( number_format_i18n( (int) $row['sold'] ) ); ?></td>
								<td class="num"><?php echo wp_kses_post( wc_price( (float) $row['revenue'] ) ); ?></td>
							</tr>
						<?php endforeach; ?>
						</tbody>
					</table>
				</div>

				<div class="sw-card">
					<div class="sw-card-head"><h3><?php esc_html_e( 'Wishes you could not meet', 'cuplora' ); ?></h3></div>
					<?php if ( ! $stats['insights']['unmet'] ) : ?>
						<p class="sw-muted"><?php esc_html_e( 'Great news: every shopper found a good match in your range.', 'cuplora' ); ?></p>
					<?php else : ?>
						<p class="sw-muted sw-small">
							<?php
							/* translators: %s: number of quizzes. */
							echo esc_html( sprintf( __( '%s quizzes found no close match. Stocking these could win more sales:', 'cuplora' ), number_format_i18n( $stats['no_match'] ) ) );
							?>
						</p>
						<ul class="sw-wishes">
							<?php foreach ( $stats['insights']['unmet'] as $wish ) : ?>
								<li>
									<span class="sw-chips">
										<?php foreach ( (array) $wish['answers'] as $question => $value ) : ?>
											<span class="sw-chip"><?php echo esc_html( isset( $q_names[ $question ][ $value ] ) ? $q_names[ $question ][ $value ] : $value ); ?></span>
										<?php endforeach; ?>
									</span>
									<strong>&times;<?php echo esc_html( number_format_i18n( (int) $wish['count'] ) ); ?></strong>
								</li>
							<?php endforeach; ?>
						</ul>
					<?php endif; ?>
				</div>
			</div>

			<div class="sw-card">
				<div class="sw-card-head"><h3><?php esc_html_e( 'What your customers are looking for', 'cuplora' ); ?></h3></div>
				<div class="sw-insights">
					<?php
					foreach ( Cuplora_Quiz::all() as $question ) :
						$values = isset( $stats['insights']['popular'][ $question['id'] ] ) ? $stats['insights']['popular'][ $question['id'] ] : array();
						$sum    = array_sum( $values );
						?>
						<div class="sw-insight">
							<p class="sw-insight-title"><?php echo esc_html( $question['label'] ); ?></p>
							<?php if ( ! $values ) : ?>
								<p class="sw-muted sw-small"><?php esc_html_e( 'No clear preference yet.', 'cuplora' ); ?></p>
							<?php endif; ?>
							<?php foreach ( array_slice( $values, 0, 3, true ) as $value => $count ) : ?>
								<div class="sw-funnel-row sw-small"><span><?php echo esc_html( isset( $question['options'][ $value ] ) ? $question['options'][ $value ] : $value ); ?></span><span><?php echo esc_html( self::pct( $count, $sum ) ); ?></span></div>
								<div class="sw-bar sw-bar-thin"><span style="width:<?php echo esc_attr( round( $sum ? ( $count / $sum ) * 100 : 0, 1 ) ); ?>%"></span></div>
							<?php endforeach; ?>
						</div>
					<?php endforeach; ?>
				</div>
			</div>

			<?php endif; ?>

			<p class="sw-muted sw-small sw-foot"><?php esc_html_e( 'Revenue counts recommended items in paid orders (processing or completed), excluding tax and shipping. All analytics are stored on your own site.', 'cuplora' ); ?></p>
		</div>
		<?php
	}
}
