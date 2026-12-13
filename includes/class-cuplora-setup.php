<?php
/**
 * Five-step setup guide.
 *
 * Nothing is locked: every feature works without finishing the guide.
 *
 * @package Cuplora
 */

defined( 'ABSPATH' ) || exit;

/**
 * Setup wizard.
 */
final class Cuplora_Setup {

	const PAGE_OPTION    = 'cuplora_page_id';
	const QUICK_PER_PAGE = 20;

	/**
	 * The page Cuplora created for the advisor, if it still exists.
	 *
	 * @return WP_Post|null
	 */
	public static function advisor_page() {
		$page_id = (int) get_option( self::PAGE_OPTION );
		$page    = $page_id ? get_post( $page_id ) : null;
		if ( ! $page || 'trash' === $page->post_status ) {
			return null;
		}
		return $page;
	}

	/**
	 * Hooks.
	 */
	public function register_hooks() {
		add_action( 'admin_post_cuplora_setup', array( $this, 'handle' ) );
	}

	/**
	 * Step titles.
	 *
	 * @return array<int, string>
	 */
	private function steps() {
		return array(
			1 => __( 'Welcome', 'cuplora' ),
			2 => __( 'AI', 'cuplora' ),
			3 => __( 'Products', 'cuplora' ),
			4 => __( 'Add to shop', 'cuplora' ),
			5 => __( 'Done', 'cuplora' ),
		);
	}

	/**
	 * URL of a step.
	 *
	 * @param int $step Step.
	 * @return string
	 */
	private function url( $step ) {
		return admin_url( 'admin.php?page=cuplora-setup&step=' . (int) $step );
	}

	/**
	 * Saves a step and moves on.
	 */
	public function handle() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'cuplora' ) );
		}
		check_admin_referer( 'cuplora_setup' );

		$step     = isset( $_POST['step'] ) ? absint( $_POST['step'] ) : 1;
		$settings = Cuplora_Settings::get();

		if ( 2 === $step ) {
			$posted           = isset( $_POST[ Cuplora_Settings::OPTION ] ) && is_array( $_POST[ Cuplora_Settings::OPTION ] ) ? wp_unslash( $_POST[ Cuplora_Settings::OPTION ] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized by Cuplora_Settings::sanitize().
			$posted['use_ai'] = empty( $posted['use_ai'] ) ? 0 : 1;
			update_option( Cuplora_Settings::OPTION, ( new Cuplora_Settings() )->sanitize( array_merge( $settings, $posted ) ) );
		}

		if ( 3 === $step ) {
			$settings['categories'] = isset( $_POST['categories'] ) && is_array( $_POST['categories'] ) ? array_values( array_filter( array_map( 'absint', wp_unslash( $_POST['categories'] ) ) ) ) : array();
			update_option( Cuplora_Settings::OPTION, $settings );
			$this->save_quick_tags();
			Cuplora_Catalog::flush_cache();
		}

		if ( 4 === $step && ! empty( $_POST['create_page'] ) ) {
			$this->create_page();
		}

		if ( 5 === $step ) {
			update_option( 'cuplora_setup_done', 1, false );
			wp_safe_redirect( admin_url( 'admin.php?page=cuplora' ) );
			exit;
		}

		if ( 3 === $step && ! empty( $_POST['qpage'] ) ) {
			// "Save and show more products": stay on the tagging step.
			wp_safe_redirect( add_query_arg( 'qpage', absint( $_POST['qpage'] ), $this->url( 3 ) ) );
			exit;
		}

		$next = ( 4 === $step && ! empty( $_POST['create_page'] ) ) ? 4 : min( 5, $step + 1 );
		wp_safe_redirect( $this->url( $next ) );
		exit;
	}

	/**
	 * Saves the quick-tag table from step 3.
	 */
	private function save_quick_tags() {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Nonce checked in handle().
		if ( empty( $_POST['tags'] ) || ! is_array( $_POST['tags'] ) ) {
			return;
		}
		$options = Cuplora_Quiz::attribute_options();
		$tags    = wp_unslash( $_POST['tags'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Each value is sanitized below.
		// phpcs:enable

		foreach ( (array) $tags as $product_id => $values ) {
			$product = wc_get_product( absint( $product_id ) );
			if ( ! $product || ! current_user_can( 'edit_post', $product->get_id() ) || ! is_array( $values ) ) {
				continue;
			}

			foreach ( array( 'type', 'strength', 'caffeine' ) as $key ) {
				$value = isset( $values[ $key ] ) ? sanitize_key( $values[ $key ] ) : '';
				if ( '' === $value ) {
					continue;
				}
				if ( isset( $options[ $key ][ $value ] ) ) {
					$product->update_meta_data( Cuplora_Product_Meta::PREFIX . $key, $value );
				}
			}

			$flavor = isset( $values['flavor'] ) ? sanitize_key( $values['flavor'] ) : '';
			if ( isset( $options['flavor'][ $flavor ] ) ) {
				$current = $product->get_meta( Cuplora_Product_Meta::PREFIX . 'flavor' );
				$current = is_array( $current ) ? $current : array();
				if ( ! in_array( $flavor, $current, true ) ) {
					array_unshift( $current, $flavor );
				}
				$product->update_meta_data( Cuplora_Product_Meta::PREFIX . 'flavor', array_values( $current ) );
			}

			$product->save();
		}
	}

	/**
	 * Creates a draft page that contains the advisor block.
	 */
	private function create_page() {
		$existing = (int) get_option( self::PAGE_OPTION );
		if ( $existing && get_post( $existing ) && 'trash' !== get_post_status( $existing ) ) {
			return;
		}

		$page_id = wp_insert_post(
			array(
				'post_type'    => 'page',
				'post_status'  => 'draft',
				'post_title'   => __( 'Find your perfect cup', 'cuplora' ),
				'post_content' => '<!-- wp:cuplora/advisor /-->',
			)
		);

		if ( $page_id && ! is_wp_error( $page_id ) ) {
			update_option( self::PAGE_OPTION, (int) $page_id, false );
		}
	}

	/**
	 * Renders the guide.
	 */
	public function render() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Navigation only.
		$step = isset( $_GET['step'] ) ? absint( $_GET['step'] ) : 1;
		$step = max( 1, min( 5, $step ) );
		?>
		<div class="wrap sw-wrap">
			<?php Cuplora_Admin::render_header( 'cuplora-setup' ); ?>
			<h1 class="screen-reader-text"><?php esc_html_e( 'Cuplora setup guide', 'cuplora' ); ?></h1>

			<ol class="sw-stepper">
				<?php foreach ( $this->steps() as $number => $title ) : ?>
					<?php
					$class = 'sw-step';
					if ( $number < $step ) {
						$class .= ' is-done';
					} elseif ( $number === $step ) {
						$class .= ' is-current';
					}
					?>
					<li class="<?php echo esc_attr( $class ); ?>"<?php echo $number === $step ? ' aria-current="step"' : ''; ?>>
						<span class="sw-step-num"><?php echo $number < $step ? '&#10003;' : esc_html( number_format_i18n( $number ) ); ?></span>
						<span class="sw-step-title"><?php echo esc_html( $title ); ?></span>
					</li>
				<?php endforeach; ?>
			</ol>

			<div class="sw-card sw-wizard">
				<?php
				switch ( $step ) {
					case 2:
						$this->step_ai();
						break;
					case 3:
						$this->step_products();
						break;
					case 4:
						$this->step_place();
						break;
					case 5:
						$this->step_done();
						break;
					default:
						$this->step_welcome();
				}
				?>
			</div>
		</div>
		<?php
	}

	/**
	 * Opens a step form.
	 *
	 * @param int $step Step.
	 */
	private function form_open( $step ) {
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		echo '<input type="hidden" name="action" value="cuplora_setup">';
		echo '<input type="hidden" name="step" value="' . esc_attr( $step ) . '">';
		wp_nonce_field( 'cuplora_setup' );
	}

	/**
	 * Back link and primary button.
	 *
	 * @param int    $step  Step.
	 * @param string $label Button label.
	 */
	private function form_actions( $step, $label ) {
		echo '<div class="sw-wizard-actions">';
		if ( $step > 1 ) {
			echo '<a class="sw-btn sw-btn-ghost" href="' . esc_url( $this->url( $step - 1 ) ) . '">' . esc_html__( 'Back', 'cuplora' ) . '</a>';
		}
		echo '<button type="submit" class="sw-btn sw-btn-primary">' . esc_html( $label ) . ' <span aria-hidden="true">&rarr;</span></button>';
		echo '</div></form>';
	}

	/**
	 * Step 1.
	 */
	private function step_welcome() {
		$features = array(
			array( 'dashicons-format-chat', __( 'A personal advisor for every shopper', 'cuplora' ), __( 'A friendly six-question quiz finds the coffee or tea each customer will love.', 'cuplora' ) ),
			array( 'dashicons-lightbulb', __( 'Smart picks from your own catalog', 'cuplora' ), __( 'AI or matching rules choose in-stock products and explain every pick.', 'cuplora' ) ),
			array( 'dashicons-chart-line', __( 'See the money it makes', 'cuplora' ), __( 'Track shoppers helped, clicks, carts and revenue from recommendations.', 'cuplora' ) ),
		);
		?>
		<div class="sw-hero">
			<span class="sw-hero-icon dashicons dashicons-coffee" aria-hidden="true"></span>
			<span class="sw-pill"><?php esc_html_e( 'AI coffee & tea advisor', 'cuplora' ); ?></span>
			<h2><?php esc_html_e( 'Welcome to Cuplora', 'cuplora' ); ?></h2>
			<p class="sw-muted"><?php esc_html_e( 'Help every visitor find their perfect cup, and turn "I am not sure what to buy" into a sale. Setup takes about three minutes.', 'cuplora' ); ?></p>
		</div>
		<div class="sw-features">
			<?php foreach ( $features as $feature ) : ?>
				<div class="sw-feature">
					<span class="sw-feature-icon dashicons <?php echo esc_attr( $feature[0] ); ?>" aria-hidden="true"></span>
					<p class="sw-feature-title"><?php echo esc_html( $feature[1] ); ?></p>
					<p class="sw-muted sw-small"><?php echo esc_html( $feature[2] ); ?></p>
				</div>
			<?php endforeach; ?>
		</div>
		<div class="sw-wizard-actions sw-center">
			<a class="sw-btn sw-btn-primary sw-btn-lg" href="<?php echo esc_url( $this->url( 2 ) ); ?>"><?php esc_html_e( 'Get started', 'cuplora' ); ?> <span aria-hidden="true">&rarr;</span></a>
		</div>
		<?php
	}

	/**
	 * Step 2.
	 */
	private function step_ai() {
		$this->form_open( 2 );
		?>
		<h2><?php esc_html_e( 'Connect AI (optional)', 'cuplora' ); ?></h2>

		<?php Cuplora_Settings::render_ai_card(); ?>
		<?php
		$this->form_actions( 2, __( 'Continue', 'cuplora' ) );
	}

	/**
	 * Step 3.
	 */
	private function step_products() {
		$settings   = Cuplora_Settings::get();
		$options    = Cuplora_Quiz::attribute_options();
		$categories = get_terms(
			array(
				'taxonomy'   => 'product_cat',
				'hide_empty' => false,
			)
		);

		$qpage = isset( $_GET['qpage'] ) ? max( 1, absint( $_GET['qpage'] ) ) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only page number.

		$args = array(
			'status'   => 'publish',
			'limit'    => self::QUICK_PER_PAGE,
			'page'     => $qpage,
			'paginate' => true,
			'return'   => 'objects',
		);
		if ( ! empty( $settings['categories'] ) ) {
			$slugs = array();
			foreach ( $settings['categories'] as $term_id ) {
				$term = get_term( (int) $term_id, 'product_cat' );
				if ( $term && ! is_wp_error( $term ) ) {
					$slugs[] = $term->slug;
				}
			}
			$args['category'] = $slugs;
		}
		$result   = wc_get_products( $args );
		$products = is_object( $result ) ? $result->products : array();
		$pages    = is_object( $result ) ? (int) $result->max_num_pages : 1;
		$total    = is_object( $result ) ? (int) $result->total : 0;

		$this->form_open( 3 );
		?>
		<h2><?php esc_html_e( 'Choose and tag your products', 'cuplora' ); ?></h2>
		<p class="sw-muted"><?php esc_html_e( 'Pick the categories that hold your coffee and tea, then give your products a quick taste profile. The better the profile, the better the match.', 'cuplora' ); ?></p>

		<?php if ( is_array( $categories ) && $categories ) : ?>
			<p class="sw-label"><?php esc_html_e( 'Recommend products from', 'cuplora' ); ?></p>
			<div class="sw-checkgrid">
				<?php foreach ( $categories as $term ) : ?>
					<label class="sw-check"><input type="checkbox" name="categories[]" value="<?php echo esc_attr( $term->term_id ); ?>" <?php checked( in_array( (int) $term->term_id, array_map( 'intval', $settings['categories'] ), true ) ); ?>> <?php echo esc_html( $term->name ); ?> <span class="sw-muted">(<?php echo esc_html( number_format_i18n( (int) $term->count ) ); ?>)</span></label>
				<?php endforeach; ?>
			</div>
			<p class="sw-muted sw-small"><?php esc_html_e( 'Leave all unticked to use every category. Save to refresh the product list below.', 'cuplora' ); ?></p>
		<?php endif; ?>

		<?php if ( $products ) : ?>
			<p class="sw-label"><?php esc_html_e( 'Quick taste profile', 'cuplora' ); ?></p>
			<div class="sw-table-wrap">
				<table class="sw-table sw-quick">
					<thead>
						<tr>
							<th scope="col"><?php esc_html_e( 'Product', 'cuplora' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Type', 'cuplora' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Main flavour', 'cuplora' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Strength', 'cuplora' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Caffeine', 'cuplora' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $products as $product ) : ?>
							<?php
							$id      = $product->get_id();
							$flavors = $product->get_meta( Cuplora_Product_Meta::PREFIX . 'flavor' );
							$current = array(
								'type'     => (string) $product->get_meta( Cuplora_Product_Meta::PREFIX . 'type' ),
								'flavor'   => is_array( $flavors ) && $flavors ? (string) reset( $flavors ) : '',
								'strength' => (string) $product->get_meta( Cuplora_Product_Meta::PREFIX . 'strength' ),
								'caffeine' => (string) $product->get_meta( Cuplora_Product_Meta::PREFIX . 'caffeine' ),
							);
							?>
							<tr>
								<td><?php echo esc_html( $product->get_name() ); ?></td>
								<?php foreach ( array( 'type', 'flavor', 'strength', 'caffeine' ) as $key ) : ?>
									<td>
										<label class="screen-reader-text" for="<?php echo esc_attr( 'sw-' . $key . '-' . $id ); ?>"><?php echo esc_html( $key ); ?></label>
										<select id="<?php echo esc_attr( 'sw-' . $key . '-' . $id ); ?>" name="<?php echo esc_attr( 'tags[' . $id . '][' . $key . ']' ); ?>">
											<option value=""><?php esc_html_e( '—', 'cuplora' ); ?></option>
											<?php foreach ( $options[ $key ] as $value => $label ) : ?>
												<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $current[ $key ], $value ); ?>><?php echo esc_html( $label ); ?></option>
											<?php endforeach; ?>
										</select>
									</td>
								<?php endforeach; ?>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
			<div class="sw-quick-pager">
				<span class="sw-muted sw-small">
					<?php
					/* translators: 1: current page, 2: number of pages, 3: number of products. */
					echo esc_html( sprintf( __( 'Page %1$s of %2$s (%3$s products). Add more flavour notes and brewing methods on each product\'s edit screen.', 'cuplora' ), number_format_i18n( $qpage ), number_format_i18n( max( 1, $pages ) ), number_format_i18n( $total ) ) );
					?>
				</span>
				<?php if ( $qpage > 1 ) : ?>
					<button type="submit" name="qpage" value="<?php echo esc_attr( $qpage - 1 ); ?>" class="sw-btn sw-btn-ghost">&larr; <?php esc_html_e( 'Save and show previous', 'cuplora' ); ?></button>
				<?php endif; ?>
				<?php if ( $qpage < $pages ) : ?>
					<button type="submit" name="qpage" value="<?php echo esc_attr( $qpage + 1 ); ?>" class="sw-btn sw-btn-ghost"><?php esc_html_e( 'Save and show more products', 'cuplora' ); ?> &rarr;</button>
				<?php endif; ?>
			</div>
		<?php else : ?>
			<div class="sw-status is-warn"><span class="dashicons dashicons-info" aria-hidden="true"></span><div><strong><?php esc_html_e( 'No published products found', 'cuplora' ); ?></strong><p><?php esc_html_e( 'Add a few coffee or tea products in WooCommerce, then come back to tag them.', 'cuplora' ); ?></p></div></div>
		<?php endif; ?>
		<?php
		$this->form_actions( 3, __( 'Save and continue', 'cuplora' ) );
	}

	/**
	 * Step 4.
	 */
	private function step_place() {
		$page = self::advisor_page();
		$this->form_open( 4 );
		?>
		<h2><?php esc_html_e( 'Add the advisor to your shop', 'cuplora' ); ?></h2>
		<p class="sw-muted"><?php esc_html_e( 'Let Cuplora create a page for you, or place it anywhere yourself.', 'cuplora' ); ?></p>

		<div class="sw-options">
			<div class="sw-option-card">
				<span class="sw-feature-icon dashicons dashicons-admin-page" aria-hidden="true"></span>
				<p class="sw-feature-title"><?php esc_html_e( 'Create a page for me', 'cuplora' ); ?></p>
				<?php if ( $page ) : ?>
					<p class="sw-muted sw-small">
						<?php
						/* translators: %s: page status, e.g. "Draft". */
						echo esc_html( sprintf( __( 'Page ready (%s).', 'cuplora' ), get_post_status_object( $page->post_status )->label ) );
						?>
					</p>
					<p>
						<a class="sw-btn sw-btn-ghost" href="<?php echo esc_url( (string) get_edit_post_link( $page->ID ) ); ?>"><?php esc_html_e( 'Edit & publish', 'cuplora' ); ?></a>
						<a class="sw-btn sw-btn-ghost" href="<?php echo esc_url( get_preview_post_link( $page ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Preview', 'cuplora' ); ?></a>
					</p>
				<?php else : ?>
					<p class="sw-muted sw-small"><?php esc_html_e( 'Creates a draft page called "Find your perfect cup" with the advisor on it. You publish it when you are ready.', 'cuplora' ); ?></p>
					<button type="submit" name="create_page" value="1" class="sw-btn sw-btn-ghost"><?php esc_html_e( 'Create page', 'cuplora' ); ?></button>
				<?php endif; ?>
			</div>
			<div class="sw-option-card">
				<span class="sw-feature-icon dashicons dashicons-block-default" aria-hidden="true"></span>
				<p class="sw-feature-title"><?php esc_html_e( 'Place it yourself', 'cuplora' ); ?></p>
				<p class="sw-muted sw-small"><?php esc_html_e( 'Using Elementor? Drag the "Cuplora Advisor" widget onto any page and style it in the Style tab. In the block editor, add the "Cuplora Advisor" block. Anywhere else, paste this shortcode:', 'cuplora' ); ?></p>
				<code class="sw-code">[cuplora_advisor]</code>
			</div>
		</div>
		<?php
		$this->form_actions( 4, __( 'Continue', 'cuplora' ) );
	}

	/**
	 * Step 5.
	 */
	private function step_done() {
		$this->form_open( 5 );
		?>
		<div class="sw-hero">
			<span class="sw-hero-icon sw-hero-done dashicons dashicons-yes" aria-hidden="true"></span>
			<h2><?php esc_html_e( 'You are all set!', 'cuplora' ); ?></h2>
			<p class="sw-muted"><?php esc_html_e( 'Cuplora is ready to help your shoppers. Your dashboard will show how many it helps and the sales it brings in.', 'cuplora' ); ?></p>
		</div>
		<ul class="sw-tips">
			<li><?php esc_html_e( 'Link to the advisor page from your menu and your shop page.', 'cuplora' ); ?></li>
			<li><?php esc_html_e( 'Add flavour notes and brewing methods to more products for sharper matches.', 'cuplora' ); ?></li>
			<li><?php esc_html_e( 'Check "Wishes you could not meet" on the dashboard for stocking ideas.', 'cuplora' ); ?></li>
		</ul>
		<div class="sw-wizard-actions sw-center">
			<button type="submit" class="sw-btn sw-btn-primary sw-btn-lg"><?php esc_html_e( 'Go to dashboard', 'cuplora' ); ?> <span aria-hidden="true">&rarr;</span></button>
		</div>
		</form>
		<?php
	}
}
